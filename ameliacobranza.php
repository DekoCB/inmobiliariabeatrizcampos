<?php
require_once 'verificar_permisos.php';

session_start();

// Verificar si el usuario ha iniciado sesión
if (!isset($_SESSION['usuario'])) {
    header("Location: loginguindales.php");
    exit();
}
// PRG: Recuperar mensaje de pago de la sesión (para evitar duplicación al recargar)
$_pago_flash = '';
if (isset($_SESSION['pago_registrado_msg'])) {
    $_pago_flash = $_SESSION['pago_registrado_msg'];
    unset($_SESSION['pago_registrado_msg']);
}

    ini_set('display_errors', 1);
    ini_set('display_startup_errors', 1);
    error_reporting(E_ALL);


    // ==================================================================================
    // CONFIGURACIÓN DE EMISOR PARA SUNAT
    // ==================================================================================
    define('EMISOR_RUC', '20612278611');
    define('EMISOR_RAZON_SOCIAL', 'LEONGRUP S.A.C.');
    define('EMISOR_NOMBRE_COMERCIAL', 'LEON INMOBILIARIA');
    define('EMISOR_DIRECCION', 'BAR. BARRIO LA LIBERTAD - PARAJE HUERTA 01');
    define('EMISOR_UBIGEO', '120104');
    define('EMISOR_DISTRITO', 'SICAYA');
    define('EMISOR_PROVINCIA', 'HUANCAYO');
    define('EMISOR_DEPARTAMENTO', 'JUNIN');
    define('EMISOR_USUARIO_SOL', 'SOLEDADG');
    define('EMISOR_CLAVE_SOL', 'Soledad1920');
    define('EMISOR_PASS_FIRMA', 'Leoninmo77');
    define('EMISOR_TIPO_PROCESO', '1'); // 1=Producción, 3=Beta

    // Configuración de la conexión a la base de datos
   $servername = "localhost";
$username = "u188616411_amelia";
$password = "Piero2007-";
$dbname = "u188616411_amelia";

    // Crear conexión
    $conn = new mysqli($servername, $username, $password, $dbname);

    // Verificar conexión
    if ($conn->connect_error) {
        die("Error de conexión: " . $conn->connect_error);
    }

    // Establecer charset
    $conn->set_charset("utf8");
    // ==========================================
    // FUNCIONES DE FILTRADO POR ASESOR
    // ==========================================

    function puedeVerTodo() {
        return isset($_SESSION['puede_ver_todo']) && $_SESSION['puede_ver_todo'] === true;
    }

    function obtenerFiltroAsesor($conn) {
        if (puedeVerTodo()) {
            return "";
        }
        
        if (isset($_SESSION['asesor_nombre'])) {
            $nombre_asesor = $conn->real_escape_string($_SESSION['asesor_nombre']);
            return " AND asesor = '$nombre_asesor'";
        }
        
        return "";
    }

    function configurarAsesorSesion() {
        $rol = isset($_SESSION['rol']) ? $_SESSION['rol'] : 'asesor';
        $responsable_nombre = isset($_SESSION['responsable_nombre']) ? $_SESSION['responsable_nombre'] : $_SESSION['nombre'];
    $puede_ver_todo = in_array($rol, ['gerencia', 'dueño', 'admin', 'administracion']);    
        
        $_SESSION['rol'] = $rol;
        $_SESSION['asesor_nombre'] = $responsable_nombre;
        $_SESSION['puede_ver_todo'] = $puede_ver_todo;
        
        error_log("Usuario: {$_SESSION['usuario']} - Rol: $rol - Responsable: $responsable_nombre - Ver todo: " . ($puede_ver_todo ? 'Sí' : 'No'));
    }

    // Configurar la sesión del asesor
    configurarAsesorSesion();
    // ✅ AGREGAR DESPUÉS DE $conn->set_charset("utf8");
    function obtenerUltimoCorrelativoCompartido($serie) {
    $bases_datos = [
            ['servidor' => 'localhost', 'usuario' => 'u188616411_amelia', 'password' => 'Piero2007-', 'bd' => 'u188616411_amelia'],
            ['servidor' => 'localhost', 'usuario' => 'u188616411_hacienda', 'password' => 'haciendaS_23', 'bd' => 'u188616411_hacienda'],
            ['servidor' => 'localhost', 'usuario' => 'u188616411_estancia', 'password' => 'Estanci4_proyec@', 'bd' => 'u188616411_estancia'],
            ['servidor' => 'localhost', 'usuario' => 'u188616411_villa', 'password' => 'Villa_alfaro19', 'bd' => 'u188616411_villa'],
            ['servidor' => 'localhost', 'usuario' => 'u188616411_haci1', 'password' => 'H4c1leon', 'bd' => 'u188616411_haci1'],
            ['servidor' => 'localhost', 'usuario' => 'u188616411_leon', 'password' => 'Le0n2025', 'bd' => 'u188616411_leon_sistema'],
            ['servidor' => 'localhost', 'usuario' => 'u188616411_suiza1', 'password' => 'Su1za1_53', 'bd' => 'u188616411_suiza1'],
            ['servidor' => 'localhost', 'usuario' => 'u188616411_pedregal_leon', 'password' => 'Pedr3gal', 'bd' => 'u188616411_pedregal']
        ];
        
        $correlativo_maximo = 0;
        
        foreach ($bases_datos as $config) {
            $conn_temp = new mysqli($config['servidor'], $config['usuario'], $config['password'], $config['bd']);
            
            if ($conn_temp->connect_error) {
                error_log("⚠️ No se pudo conectar a {$config['bd']}: " . $conn_temp->connect_error);
                continue;
            }
            
            // ✅ CORREGIDO: Usar la tabla correcta
            $query = "SELECT MAX(CAST(numero_comprobante AS UNSIGNED)) as ultimo 
                    FROM comprobantes_electronicos 
                    WHERE serie_comprobante = ?";
            
            $stmt = $conn_temp->prepare($query);
            if ($stmt) {
                $stmt->bind_param("s", $serie);
                $stmt->execute();
                $resultado = $stmt->get_result();
                
                if ($resultado) {
                    $fila = $resultado->fetch_assoc();
                    $ultimo = $fila['ultimo'] ?? 0;
                    
                    if ($ultimo > $correlativo_maximo) {
                        $correlativo_maximo = $ultimo;
                        error_log("✅ {$config['bd']}: Máximo encontrado = $ultimo para serie $serie");
                    }
                }
                
                $stmt->close();
            } else {
                error_log("⚠️ Error preparando query en {$config['bd']}: " . $conn_temp->error);
            }
            
            $conn_temp->close();
        }
        
        error_log("📊 CORRELATIVO MÁXIMO COMPARTIDO para serie $serie: $correlativo_maximo");
        return $correlativo_maximo;
    }
    // Crear directorios si no existen
    if (!file_exists(__DIR__ . '/comprobantes/pdf/')) {
        mkdir(__DIR__ . '/comprobantes/pdf/', 0777, true);
    }

    function formatearMonto($valor, $decimales = 2) {
        if ($valor === null || $valor === '' || !is_numeric($valor)) {
            return number_format(0, $decimales, '.', ',');
        }
        return number_format(floatval($valor), $decimales, '.', ',');
    }

    // ==================================================================================
    // FUNCIÓN PARA GENERAR COMPROBANTE ELECTRÓNICO
    // ==================================================================================
    // ==================================================================================
    // FUNCIÓN PARA GENERAR COMPROBANTE ELECTRÓNICO
    // ==================================================================================
    function generarComprobanteElectronico($datosPago, $datosCliente, $conn) {
        $tipoComprobante = isset($datosPago['tipo_comprobante']) ? $datosPago['tipo_comprobante'] : '03';
        $serie = ($tipoComprobante == '01') ? 'F001' : 'B001';
        
        // ✅ CALCULAR TOTALES SEGÚN TIPO DE OPERACIÓN
        $totalGravadas = isset($datosPago['total_gravadas']) ? $datosPago['total_gravadas'] : 0;
        $totalExoneradas = isset($datosPago['total_exoneradas']) ? $datosPago['total_exoneradas'] : 0;
        $totalInafectas = isset($datosPago['total_inafectas']) ? $datosPago['total_inafectas'] : 0;
        $totalGratuitas = isset($datosPago['total_gratuitas']) ? $datosPago['total_gratuitas'] : 0;
        $igvMonto = isset($datosPago['igv_comprobante']) ? $datosPago['igv_comprobante'] : 0;
        $subtotalBase = isset($datosPago['subtotal_base']) ? $datosPago['subtotal_base'] : 0;
        
        // Si no vienen los totales calculados, hacer cálculo tradicional
        if ($totalGravadas == 0 && $totalExoneradas == 0 && $igvMonto == 0) {
            $valorSinIgv = round($datosPago['monto'] / 1.18, 2);
            $igvMonto = round($datosPago['monto'] - $valorSinIgv, 2);
            $totalGravadas = $valorSinIgv;
            $subtotalBase = $valorSinIgv;
        }
        
        if ($tipoComprobante == '01') {
            $tipoDocCliente = '6';
            $numeroDocCliente = isset($datosCliente['ruc']) ? $datosCliente['ruc'] : $datosCliente['dni'];
            $nombreCliente = isset($datosCliente['razon_social']) ? $datosCliente['razon_social'] : $datosCliente['nombres'] . ' ' . $datosCliente['apellidos'];
            $direccionCliente = isset($datosCliente['direccion_fiscal']) ? $datosCliente['direccion_fiscal'] : $datosCliente['direccion'];
            
            $ubigeoCliente = isset($datosCliente['ubigeo_fiscal']) ? $datosCliente['ubigeo_fiscal'] : '120104';
            $departamentoCliente = isset($datosCliente['departamento_fiscal']) ? $datosCliente['departamento_fiscal'] : 'JUNIN';
            $provinciaCliente = isset($datosCliente['provincia_fiscal']) ? $datosCliente['provincia_fiscal'] : 'HUANCAYO';
            $distritoCliente = isset($datosCliente['distrito_fiscal']) ? $datosCliente['distrito_fiscal'] : 'SICAYA';
            
            error_log("📄 FACTURA - RUC: $numeroDocCliente | Razón Social: $nombreCliente");
            
        } else {
            $tipoDocCliente = isset($datosCliente['tipo_documento']) ? $datosCliente['tipo_documento'] : '1';
            $numeroDocCliente = $datosCliente['dni'];
            $nombreCliente = $datosCliente['nombres'] . ' ' . $datosCliente['apellidos'];
            $direccionCliente = $datosCliente['direccion'] ?? '';
            
            $ubigeoCliente = '';
            $departamentoCliente = '';
            $provinciaCliente = '';
            $distritoCliente = '';
            
            error_log("🧾 BOLETA - DNI: $numeroDocCliente | Nombre: $nombreCliente");
        }
        
        // ✅ PREPARAR ARRAY DE COMPROBANTE CON TOTALES CORRECTOS
        $datosComprobante = array(
            'emisor_ruc' => EMISOR_RUC,
            'emisor_tipodoc' => '6',
            'emisor_nombre_comercial' => EMISOR_NOMBRE_COMERCIAL,
            'emisor_razon_social' => EMISOR_RAZON_SOCIAL,
            'emisor_ubigeo' => EMISOR_UBIGEO,
            'emisor_direccion' => EMISOR_DIRECCION,
            'emisor_departamento' => EMISOR_DEPARTAMENTO,
            'emisor_provincia' => EMISOR_PROVINCIA,
            'emisor_distrito' => EMISOR_DISTRITO,
            'emisor_codigopais' => 'PE',
            'emisor_usuariosol' => EMISOR_USUARIO_SOL,
            'emisor_clavesol' => EMISOR_CLAVE_SOL,
            'emisor_pass_firma' => EMISOR_PASS_FIRMA,
            'emisor_tipoproceso' => EMISOR_TIPO_PROCESO,
            
            'tipo_comprobante' => $tipoComprobante,
            'serie_comprobante' => $serie,
            'numero_comprobante' => obtenerSiguienteNumero($conn, $serie, $tipoComprobante),
            'fecha_comprobante' => $datosPago['fecha_pago'],
            'hora_comprobante' => date('H:i:s'),
            'codmoneda_comprobante' => 'PEN',
            
            'cliente_tipodocumento' => $tipoDocCliente,
            'cliente_numerodocumento' => $numeroDocCliente,
            'cliente_nombre' => $nombreCliente,
            'cliente_direccion' => $direccionCliente,
            'cliente_codigoubigeo' => $ubigeoCliente,
            'cliente_departamento' => $departamentoCliente,
            'cliente_provincia' => $provinciaCliente,
            'cliente_distrito' => $distritoCliente,
            'cliente_ciudad' => isset($datosCliente['ciudad_fiscal']) ? $datosCliente['ciudad_fiscal'] : '',
            'cliente_pais' => isset($datosCliente['pais_fiscal']) ? $datosCliente['pais_fiscal'] : 'PE',
            
            // ✅ TOTALES CON SOPORTE PARA CON/SIN IGV
            'txt_total_gravadas' => number_format($totalGravadas, 2, '.', ''),
            'txt_total_exoneradas' => number_format($totalExoneradas, 2, '.', ''),
            'txt_total_inafectas' => number_format($totalInafectas, 2, '.', ''),
            'txt_total_gratuitas' => number_format($totalGratuitas, 2, '.', ''),
            'txt_subtotal_comprobante' => number_format($subtotalBase, 2, '.', ''),
            'txt_igv_porcentaje' => $totalGravadas > 0 ? '18.00' : '0.00',
            'txt_igv_comprobante' => number_format($igvMonto, 2, '.', ''),
            'txt_total_comprobante' => number_format($datosPago['monto'], 2, '.', ''),
            'txt_total_letras' => numeroALetras($datosPago['monto']),
            'observacion_documento' => $datosPago['notas'] ?? 'Pago de cuota mensual'
        );
        
        // ✅ PREPARAR ITEMS DEL DETALLE
        $precioUnitario = $subtotalBase > 0 ? $subtotalBase : $datosPago['monto'];
        $igvItem = $igvMonto;
        
        $items = array(
            array(
                'txtITEM' => '1',
                'txtCODIGO_DET' => 'SRV001',
                'txtDESCRIPCION_DET' => 'CUOTA MENSUAL - LOTE ' . strtoupper($datosCliente['manzana']) . '-' . strtoupper($datosCliente['lote']),
                'txtUNIDAD_MEDIDA_DET' => 'NIU',
                'txtCANTIDAD_DET' => '1',
                'txtPRECIO_SIN_IGV_DET' => number_format($precioUnitario, 2, '.', ''),
                'txtPRECIO_DET' => number_format($datosPago['monto'], 2, '.', ''),
                'txtIMPORTE_DET' => number_format($precioUnitario, 2, '.', ''),
                'txtPRECIO_TIPO_CODIGO' => '01',
                'txtCOD_TIPO_OPERACION' => $totalGravadas > 0 ? '10' : ($totalExoneradas > 0 ? '20' : '30'),
                'txtIGV' => number_format($igvItem, 2, '.', '')
            )
        );
        
        $datosComprobante['datadetalle'] = json_encode($items);
        
        error_log("===== GENERANDO COMPROBANTE =====");
        error_log("Tipo: " . ($tipoComprobante == '01' ? 'FACTURA' : 'BOLETA'));
        error_log("Serie: $serie");
        error_log("Gravadas: " . $totalGravadas . " | Exoneradas: " . $totalExoneradas);
        error_log("IGV: " . $igvMonto . " | Total: " . $datosPago['monto']);
        error_log("==================================");
        
        $resultado = procesarComprobanteSUNAT($datosComprobante);
        
        return $resultado;
    }
    // ==================================================================================
    // FUNCIÓN PARA PROCESAR COMPROBANTE EN SUNAT
    // ==================================================================================
    function procesarComprobanteSUNAT($datos) {
        // Forzar que el tipo de proceso sea string '1'
        $datos['emisor_tipoproceso'] = '1';
        
        // Log detallado
        error_log("=== ENVIANDO A SUNAT ===");
        error_log("RUC: " . $datos['emisor_ruc']);
        error_log("Tipo Proceso: " . $datos['emisor_tipoproceso'] . " (tipo: " . gettype($datos['emisor_tipoproceso']) . ")");
        error_log("Usuario SOL: " . $datos['emisor_usuariosol']);
        error_log("Pass Firma definido: " . (isset($datos['emisor_pass_firma']) ? 'SÍ' : 'NO'));
        error_log("Monto: " . $datos['txt_total_comprobante']);
        error_log("========================");
        
        $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? "https" : "http";
        $domain = $_SERVER['HTTP_HOST'];
        $url = $protocol . "://" . $domain . "/controllers/procesar_data.php";
        
        // Preparar datos para envío
        $postData = http_build_query($datos);
        
        error_log("URL destino: $url");
        error_log("Datos POST (primeros 500 chars): " . substr($postData, 0, 500));
        
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_POST, 1);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $postData);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 60);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        
        $respuesta = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        
        if (curl_errno($ch)) {
            $error = curl_error($ch);
            curl_close($ch);
            error_log("ERROR CURL: $error");
            return array(
                'success' => false,
                'error' => 'Error de conexión: ' . $error
            );
        }
        
        curl_close($ch);
        
        error_log("=== RESPUESTA RECIBIDA ===");
        error_log("HTTP Code: $httpCode");
        error_log("Respuesta (primeros 1000 chars): " . substr($respuesta, 0, 1000));
        error_log("==========================");
        
        if ($httpCode != 200) {
            return array(
                'success' => false,
                'error' => 'Error HTTP: ' . $httpCode,
                'respuesta_raw' => $respuesta
            );
        }
        
        $resultado = json_decode($respuesta, true);
        
        if (json_last_error() !== JSON_ERROR_NONE) {
            error_log("ERROR JSON: " . json_last_error_msg());
            return array(
                'success' => false,
                'error' => 'Error al decodificar respuesta: ' . json_last_error_msg(),
                'respuesta_raw' => $respuesta
            );
        }
        
        return $resultado;
    }
    // ==================================================================================
    // FUNCIÓN AUXILIAR: Obtener siguiente número de comprobante
    // ==================================================================================
    function obtenerSiguienteNumero($conn, $serie, $tipoComprobante) {
        // 🔥 USAR LA FUNCIÓN DE CORRELATIVO COMPARTIDO
        $ultimoNumero = obtenerUltimoCorrelativoCompartido($serie);
        $siguienteNumero = $ultimoNumero + 1;
        $numeroFormateado = str_pad($siguienteNumero, 8, '0', STR_PAD_LEFT);
        
        error_log("📊 Correlativo compartido - Serie: $serie | Último: $ultimoNumero | Siguiente: $numeroFormateado");
        
        return $numeroFormateado;
    }

    // ==================================================================================
    // FUNCIÓN AUXILIAR: Convertir número a letras
    // ==================================================================================
    function numeroALetras($numero) {
        $formatter = new NumberFormatter('es', NumberFormatter::SPELLOUT);
        $entero = floor($numero);
        $decimales = round(($numero - $entero) * 100);
        
        $letras = strtoupper($formatter->format($entero));
        return $letras . ' CON ' . str_pad($decimales, 2, '0', STR_PAD_LEFT) . '/100 SOLES';
    }

    // Inicializar variables
    $mensaje = "";
    $error = "";
    $mostrarFormulario = false;
    $clienteEncontrado = null;
    $pagoRegistrado = false;
    $activeTab = isset($_GET['tab']) ? $_GET['tab'] : 'registro';

    // Verificar si las tablas existen
    $tableClientes = $conn->query("SHOW TABLES LIKE 'clientes'");
    $tablePagos = $conn->query("SHOW TABLES LIKE 'pagos'");

    if ($tableClientes->num_rows == 0) {
        $error = "La tabla 'clientes' no existe en la base de datos.";
    }

    // ==================================================================================
    // CREAR TABLA PARA COMPROBANTES ELECTRÓNICOS SI NO EXISTE
    // ==================================================================================
    $tableComprobantes = $conn->query("SHOW TABLES LIKE 'comprobantes_electronicos'");
    if ($tableComprobantes->num_rows == 0) {
        $sqlCrearTablaComprobantes = "CREATE TABLE comprobantes_electronicos (
            id INT(11) AUTO_INCREMENT PRIMARY KEY,
            pago_id INT(11) NOT NULL,
            tipo_comprobante VARCHAR(2) NOT NULL,
            serie_comprobante VARCHAR(4) NOT NULL,
            numero_comprobante VARCHAR(8) NOT NULL,
            fecha_emision DATE NOT NULL,
            cliente_dni VARCHAR(20) NOT NULL,
            monto_total DECIMAL(10,2) NOT NULL,
            hash_cpe VARCHAR(255),
            xml_path VARCHAR(500),
            cdr_path VARCHAR(500),
            pdf_path VARCHAR(500),
            estado_sunat VARCHAR(50),
            codigo_respuesta VARCHAR(10),
            descripcion_respuesta TEXT,
            fecha_registro TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX (pago_id),
            INDEX (cliente_dni),
            INDEX (serie_comprobante, numero_comprobante)
        )";
        
        if ($conn->query($sqlCrearTablaComprobantes) === TRUE) {
            $mensaje .= "Tabla de comprobantes electrónicos creada correctamente. ";
        } else {
            $error .= "Error al crear la tabla de comprobantes electrónicos: " . $conn->error;
        }
    }

    // Verificar si el campo DNI tiene un índice en la tabla clientes
    $indexExists = false;
    if ($tableClientes->num_rows > 0) {
        $checkIndex = $conn->query("SHOW INDEX FROM clientes WHERE Column_name = 'dni'");
        if ($checkIndex->num_rows == 0) {
            $conn->query("ALTER TABLE clientes ADD INDEX idx_dni (dni)");
            $mensaje .= "Se ha creado un índice en la columna DNI. ";
        } else {
            $indexExists = true;
        }
    }

    // Verificar y añadir el campo precio_restante si no existe
    if ($tableClientes->num_rows > 0) {
        $checkColumn = $conn->query("SHOW COLUMNS FROM clientes LIKE 'precio_restante'");
        if ($checkColumn->num_rows == 0) {
            $conn->query("ALTER TABLE clientes ADD COLUMN precio_restante DECIMAL(10,2) DEFAULT NULL");
            $conn->query("UPDATE clientes SET precio_restante = precio_lote");
            $mensaje .= "Se ha añadido campo para el seguimiento del capital pendiente. ";
            $conn->query("ALTER TABLE pagos ADD COLUMN cliente_lote_id INT DEFAULT NULL");
            $conn->query("ALTER TABLE pagos ADD INDEX (cliente_lote_id)");
            $mensaje .= "Se ha añadido campo para identificar el lote específico en los pagos. ";
            $pagosModificado = true;
        }
    }

    // Verificar y añadir el campo total_pagado si no existe
    if ($tableClientes->num_rows > 0) {
        $checkTotalPagadoColumn = $conn->query("SHOW COLUMNS FROM clientes LIKE 'total_pagado'");
        if ($checkTotalPagadoColumn->num_rows == 0) {
            $conn->query("ALTER TABLE clientes ADD COLUMN total_pagado DECIMAL(10,2) DEFAULT 0");
            $mensaje .= "Se ha añadido campo para el seguimiento del total pagado. ";
        }
    }

    // Ampliar clientes.estado a VARCHAR para permitir 'amortizado', 'pagado', etc.
    if ($tableClientes->num_rows > 0) {
        $colEstado = $conn->query("SHOW COLUMNS FROM clientes LIKE 'estado'");
        if ($colEstado->num_rows > 0) {
            $colInfo = $colEstado->fetch_assoc();
            if (stripos($colInfo['Type'], 'enum') !== false && stripos($colInfo['Type'], 'amortizado') === false) {
                $conn->query("ALTER TABLE clientes MODIFY COLUMN estado VARCHAR(50) NOT NULL DEFAULT 'reservado'");
            }
        }
    }

    function generarCronograma($clienteDni, $numeroCuotas, $montoTotal, $fechaInicio, $clienteLotelId, $conn) {
        $eliminarCronograma = $conn->prepare("DELETE FROM cronograma_pagos WHERE cliente_dni = ? AND cliente_lote_id = ?");
        $eliminarCronograma->bind_param("si", $clienteDni, $clienteLotelId);
        $eliminarCronograma->execute();
        $eliminarCronograma->close();
        
        $stmtCliente = $conn->prepare("SELECT precio_lote, cuota_mensual FROM clientes WHERE id = ?");
        $stmtCliente->bind_param("i", $clienteLotelId);
        $stmtCliente->execute();
        $clienteInfo = $stmtCliente->get_result()->fetch_assoc();
        $stmtCliente->close();
        
        $pagosAnteriores = obtenerTotalPagadoPorCliente($clienteLotelId, $conn);
        
        $pagoInicialTotal = $pagosAnteriores['total_reserva'] + $pagosAnteriores['total_inicial'];
        $montoParaCronograma = $clienteInfo['precio_lote'] - $pagoInicialTotal;
        
        $montoPorCuota = floatval($clienteInfo['cuota_mensual']);
        
        if ($montoPorCuota <= 0) {
            $montoPorCuota = round($montoParaCronograma / $numeroCuotas, 2);
        }
        
        error_log("🎯 CRONOGRAMA GENERADO: precio_lote={$clienteInfo['precio_lote']}, pago_inicial_total=$pagoInicialTotal, monto_para_cronograma=$montoParaCronograma, cuota_mensual=$montoPorCuota");
        
        $fechaActual = new DateTime($fechaInicio);
        
        for ($i = 1; $i <= $numeroCuotas; $i++) {
            if ($i > 1) {
                $fechaActual->modify('+1 month');
            }
            
            $fechaVencimiento = $fechaActual->format('Y-m-d');
            $montoCuotaActual = $montoPorCuota;
            
            $insertarCuota = $conn->prepare("INSERT INTO cronograma_pagos (cliente_dni, fecha_vencimiento, numero_cuota, monto, estado, cliente_lote_id) VALUES (?, ?, ?, ?, 'pendiente', ?)");
            $insertarCuota->bind_param("ssidi", $clienteDni, $fechaVencimiento, $i, $montoCuotaActual, $clienteLotelId);
            $insertarCuota->execute();
            $insertarCuota->close();
        }
        
        return true;
    }

    $tableCronogramaCheck = $conn->query("SHOW TABLES LIKE 'cronograma_pagos'");
    if ($tableCronogramaCheck && $tableCronogramaCheck->num_rows > 0) {
        $checkClienteLoteIdColumn = $conn->query("SHOW COLUMNS FROM cronograma_pagos LIKE 'cliente_lote_id'");
        if ($checkClienteLoteIdColumn->num_rows == 0) {
            $conn->query("ALTER TABLE cronograma_pagos ADD COLUMN cliente_lote_id INT DEFAULT NULL");
            $conn->query("ALTER TABLE cronograma_pagos ADD INDEX (cliente_lote_id)");
            $mensaje .= "Se ha añadido campo cliente_lote_id al cronograma. ";
        }
        
        $updateCronograma = "UPDATE cronograma_pagos cp 
                            JOIN clientes c ON cp.cliente_dni = c.dni 
                            SET cp.cliente_lote_id = c.id 
                            WHERE cp.cliente_lote_id IS NULL";
        
        if ($conn->query($updateCronograma)) {
            $mensaje .= "Se han actualizado los registros del cronograma con cliente_lote_id. ";
        }
    }

    // Verificar y añadir el campo numero_cuotas si no existe
    if ($tableClientes->num_rows > 0) {
        $checkColumn = $conn->query("SHOW COLUMNS FROM clientes LIKE 'numero_cuotas'");
        if ($checkColumn->num_rows == 0) {
            $conn->query("ALTER TABLE clientes ADD COLUMN numero_cuotas INT DEFAULT 0");
            $mensaje .= "Se ha añadido campo para el número de cuotas. ";
        }
    }

    // Verificar y añadir la tabla de cronograma si no existe
    $tableCronograma = $conn->query("SHOW TABLES LIKE 'cronograma_pagos'");
    if ($tableCronograma->num_rows == 0) {
        $sqlCrearTablaCronograma = "CREATE TABLE cronograma_pagos (
            id INT(11) AUTO_INCREMENT PRIMARY KEY,
            cliente_dni VARCHAR(20) NOT NULL,
            fecha_vencimiento DATE NOT NULL,
            numero_cuota INT NOT NULL,
            monto DECIMAL(10,2) NOT NULL,
            estado VARCHAR(50) DEFAULT 'pendiente',
            cliente_lote_id INT DEFAULT NULL,
            INDEX (cliente_dni),
            INDEX (cliente_lote_id),
            FOREIGN KEY (cliente_dni) REFERENCES clientes(dni)
        )";
        
        if ($conn->query($sqlCrearTablaCronograma) === TRUE) {
            $mensaje .= "Tabla de cronograma creada correctamente con cliente_lote_id. ";
        } else {
            $sqlSinFK = "CREATE TABLE cronograma_pagos (
                id INT(11) AUTO_INCREMENT PRIMARY KEY,
                cliente_dni VARCHAR(20) NOT NULL,
                fecha_vencimiento DATE NOT NULL,
                numero_cuota INT NOT NULL,
                monto DECIMAL(10,2) NOT NULL,
                estado VARCHAR(50) DEFAULT 'pendiente',
                cliente_lote_id INT DEFAULT NULL,
                INDEX (cliente_dni),
                INDEX (cliente_lote_id)
            )";
            
            if ($conn->query($sqlSinFK) === TRUE) {
                $mensaje .= "Tabla de cronograma creada sin restricción de clave foránea pero con cliente_lote_id. ";
            } else {
                $error = "Error al crear la tabla de cronograma: " . $conn->error;
            }
        }
    }

    // Verificar si la tabla de pagos existe, si no, crearla
    if ($tablePagos->num_rows == 0) {
        $columnTypeQuery = $conn->query("SHOW COLUMNS FROM clientes WHERE Field = 'dni'");
        $columnInfo = $columnTypeQuery->fetch_assoc();
        $dniColumnType = $columnInfo['Type'];
        
        $sqlCrearTablaPagos = "CREATE TABLE pagos (
            id INT(11) AUTO_INCREMENT PRIMARY KEY,
            cliente_dni $dniColumnType NOT NULL,
            fecha_pago DATE NOT NULL,
            fecha_inicio DATE NOT NULL,
            fecha_final DATE NOT NULL,
            monto DECIMAL(10,2) NOT NULL,
            estado VARCHAR(50) NOT NULL,
            notas TEXT,
            fecha_registro TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            es_pago_inicial TINYINT(1) DEFAULT 0,
            es_reserva TINYINT(1) DEFAULT 0,
            INDEX (cliente_dni),
            FOREIGN KEY (cliente_dni) REFERENCES clientes(dni)
        )";
        
        if ($conn->query($sqlCrearTablaPagos) === TRUE) {
            $mensaje .= "Tabla de pagos creada correctamente.";
        } else {
            $sqlSinFK = "CREATE TABLE pagos (
                id INT(11) AUTO_INCREMENT PRIMARY KEY,
                cliente_dni $dniColumnType NOT NULL,
                fecha_pago DATE NOT NULL,
                fecha_inicio DATE NOT NULL,
                fecha_final DATE NOT NULL,
                monto DECIMAL(10,2) NOT NULL,
                estado VARCHAR(50) NOT NULL,
                notas TEXT,
                fecha_registro TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                es_pago_inicial TINYINT(1) DEFAULT 0,
                es_reserva TINYINT(1) DEFAULT 0,
                INDEX (cliente_dni)
            )";
            
            if ($conn->query($sqlSinFK) === TRUE) {
                $mensaje .= "Tabla de pagos creada sin restricción de clave foránea. ";
            } else {
                $error = "Error al crear la tabla de pagos: " . $conn->error;
            }
        }
    } else {
        $checkPagoInicialColumn = $conn->query("SHOW COLUMNS FROM pagos LIKE 'es_pago_inicial'");
        if ($checkPagoInicialColumn->num_rows == 0) {
            $conn->query("ALTER TABLE pagos ADD COLUMN es_pago_inicial TINYINT(1) DEFAULT 0");
            $mensaje .= "Se ha añadido campo para identificar pagos iniciales. ";
        }
        
        $checkReservaColumn = $conn->query("SHOW COLUMNS FROM pagos LIKE 'es_reserva'");
        if ($checkReservaColumn->num_rows == 0) {
            $conn->query("ALTER TABLE pagos ADD COLUMN es_reserva TINYINT(1) DEFAULT 0");
            $mensaje .= "Se ha añadido campo para identificar pagos de reserva. ";
        }

        $checkArchivoCol = $conn->query("SHOW COLUMNS FROM pagos LIKE 'archivo_comprobante'");
        if ($checkArchivoCol->num_rows == 0) {
            $conn->query("ALTER TABLE pagos ADD COLUMN archivo_comprobante VARCHAR(255) NULL");
        }
    }
    $conn->query("CREATE TABLE IF NOT EXISTS pago_archivos (
        id INT AUTO_INCREMENT PRIMARY KEY,
        pago_id INT NOT NULL,
        nombre_archivo VARCHAR(255) NOT NULL,
        fecha_subida DATETIME DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_pago (pago_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $todosLosClientes = [];
    if ($tableClientes->num_rows > 0) {
    $filtroAsesor = obtenerFiltroAsesor($conn);
    $sql = "SELECT c.* FROM clientes c WHERE 1=1 $filtroAsesor ORDER BY c.apellidos ASC, c.id ASC";
    $resultClientes = $conn->query($sql);
        
        if ($resultClientes !== false) {
            while ($cliente = $resultClientes->fetch_assoc()) {
                $todosLosClientes[] = $cliente;
            }
        }
    }

    $mostrarSelectorLotes = false;
    $multipleLotes = [];
    // ==================================================================================
    // ✅ NUEVA FUNCIONALIDAD: BUSCAR POR MANZANA Y LOTE
    // ==================================================================================
    if (isset($_POST['buscar_lote'])) {
        $manzana_busqueda = strtoupper(mysqli_real_escape_string($conn, $_POST['manzana_busqueda']));
        $lote_busqueda = mysqli_real_escape_string($conn, $_POST['lote_busqueda']);
        
        $filtroAsesor = obtenerFiltroAsesor($conn);
        $sql = "SELECT * FROM clientes WHERE manzana = ? AND lote = ? $filtroAsesor";
        $stmt = $conn->prepare($sql);
        
        if ($stmt === false) {
            $error = "Error al preparar la consulta: " . $conn->error;
        } else {
            $stmt->bind_param("ss", $manzana_busqueda, $lote_busqueda);
            $stmt->execute();
            $resultado = $stmt->get_result();
            
            if ($resultado->num_rows > 0) {
                $lotesCliente = [];
                while($row = $resultado->fetch_assoc()) {
                    $lotesCliente[] = $row;
                }
                
                if (count($lotesCliente) > 1) {
                    // Múltiples clientes en el mismo lote (raro pero posible)
                    $clienteEncontrado = null;
                    $mostrarFormulario = false;
                    $mostrarSelectorLotes = true;
                    $multipleLotes = $lotesCliente;
                } else {
                    // Un solo cliente encontrado
                    $clienteEncontrado = $lotesCliente[0];
                    $mostrarFormulario = true;
                    $mostrarSelectorLotes = false;
                }
            } else {
                $error = "No se encontró ningún cliente con el lote: <strong>$manzana_busqueda-$lote_busqueda</strong>";
            }
            
            $stmt->close();
        }
        
        $activeTab = 'registro';
    }
    if (isset($_POST['buscar_dni'])) {
        $dni_busqueda = mysqli_real_escape_string($conn, $_POST['dni_busqueda']);
        
    $filtroAsesor = obtenerFiltroAsesor($conn);
    $sql = "SELECT * FROM clientes WHERE dni = ? $filtroAsesor";
    $stmt = $conn->prepare($sql);
        
        if ($stmt === false) {
            $error = "Error al preparar la consulta: " . $conn->error;
        } else {
            $stmt->bind_param("s", $dni_busqueda);
            $stmt->execute();
            $resultado = $stmt->get_result();
            
            if ($resultado->num_rows > 0) {
                $lotesCliente = [];
                while($row = $resultado->fetch_assoc()) {
                    $lotesCliente[] = $row;
                }
                
                if (count($lotesCliente) > 1) {
                    $clienteEncontrado = null;
                    $mostrarFormulario = false;
                    $mostrarSelectorLotes = true;
                    $multipleLotes = $lotesCliente;
                } else {
                    $clienteEncontrado = $lotesCliente[0];
                    $mostrarFormulario = true;
                    $mostrarSelectorLotes = false;
                }
            } else {
                $error = "No se encontró ningún cliente con el DNI: " . $dni_busqueda;
            }
            
            $stmt->close();
        }
        
        $activeTab = 'registro';
    } 

    if (isset($_POST['seleccionar_lote']) && isset($_POST['cliente_id'])) {
        $cliente_id = intval($_POST['cliente_id']);
        
        $stmt = $conn->prepare("SELECT * FROM clientes WHERE id = ? LIMIT 1");
        
        if ($stmt === false) {
            $error = "Error al preparar la consulta: " . $conn->error;
        } else {
            $stmt->bind_param("i", $cliente_id);
            $stmt->execute();
            $resultado = $stmt->get_result();
            
            if ($resultado->num_rows > 0) {
                $clienteEncontrado = $resultado->fetch_assoc();
                $mostrarFormulario = true;
                $mostrarSelectorLotes = false;
                
                $checkCronograma = $conn->prepare("SELECT COUNT(*) as total FROM cronograma_pagos WHERE cliente_dni = ? AND cliente_lote_id = ?");
                $checkCronograma->bind_param("si", $clienteEncontrado['dni'], $cliente_id);
                $checkCronograma->execute();
                $resultCronograma = $checkCronograma->get_result();
                $cronogramaExiste = $resultCronograma->fetch_assoc()['total'] > 0;
                $checkCronograma->close();
                
                if (!$cronogramaExiste && isset($clienteEncontrado['numero_cuotas']) && $clienteEncontrado['numero_cuotas'] > 0) {
                    $fechaInicio = date('Y-m-d');
                    generarCronograma(
                        $clienteEncontrado['dni'], 
                        $clienteEncontrado['numero_cuotas'], 
                        $clienteEncontrado['precio_restante'], 
                        $fechaInicio, 
                        $cliente_id,
                        $conn
                    );
                    $mensaje .= "Cronograma generado para el lote específico. ";
                }
            } else {
                $error = "No se encontró el cliente seleccionado.";
            }
            
            $stmt->close();
        }
        
        $activeTab = 'registro';
    }

    function determinarEstadoCliente($cliente, $conn) {
        $precio_lote = floatval($cliente['precio_lote']);
        $total_pagado = floatval($cliente['total_pagado']);
        
        if ($total_pagado >= $precio_lote) {
            return 'pagado';
        }
        
        $estado_actual = strtolower(trim($cliente['estado']));
        
        $estados_validos = ['financiamiento', 'financiado', 'reservado', 'pagado', 'contado'];
        
        if (in_array($estado_actual, $estados_validos)) {
            if ($estado_actual == 'financiado') {
                return 'financiamiento';
            }
            if ($estado_actual == 'contado') {
                return 'pagado';
            }
            return $estado_actual;
        }
        
        $stmtPagos = $conn->prepare("
            SELECT COUNT(*) as total_pagos,
                MAX(CASE WHEN es_pago_inicial = 1 THEN 1 ELSE 0 END) as tiene_financiamiento,
                MAX(CASE WHEN es_reserva = 1 THEN 1 ELSE 0 END) as tiene_reserva,
                MAX(CASE WHEN estado = 'contado' THEN 1 ELSE 0 END) as tiene_contado
            FROM pagos 
            WHERE cliente_lote_id = ?
        ");
        
        $stmtPagos->bind_param("i", $cliente['id']);
        $stmtPagos->execute();
        $resultPagos = $stmtPagos->get_result();
        $infoPagos = $resultPagos->fetch_assoc();
        $stmtPagos->close();
        
        $total_pagos = intval($infoPagos['total_pagos']);
        
        if ($total_pagos == 0) {
            return 'sin_pagos';
        }
        
        if ($infoPagos['tiene_contado']) {
            return 'pagado';
        } elseif ($infoPagos['tiene_financiamiento']) {
            return 'financiamiento';
        } elseif ($infoPagos['tiene_reserva']) {
            return 'reservado';
        }
        
        return 'pendiente';
    }

    function sincronizarLoteConPagoCompleto($clienteId, $conn) {
        try {
            $stmtCliente = $conn->prepare("
                SELECT manzana, lote, precio_lote, total_pagado, estado 
                FROM clientes 
                WHERE id = ?
            ");
            
            $stmtCliente->bind_param("i", $clienteId);
            $stmtCliente->execute();
            $resultCliente = $stmtCliente->get_result();
            
            if ($resultCliente->num_rows === 0) {
                $stmtCliente->close();
                return false;
            }
            
            $cliente = $resultCliente->fetch_assoc();
            $stmtCliente->close();
            
            $totalPagado = floatval($cliente['total_pagado']);
            $precioLote = floatval($cliente['precio_lote']);
            
            $nuevoEstadoLote = '';
            
            if ($totalPagado >= $precioLote) {
                $nuevoEstadoLote = 'Vendido';
                $nuevoEstadoCliente = 'pagado';
            } else {
                $estadoCliente = strtolower(trim($cliente['estado']));
                
                if ($estadoCliente === 'reservado') {
                    $nuevoEstadoLote = 'Reservado';
                } elseif (in_array($estadoCliente, ['financiamiento', 'financiado', 'amortizado'])) {
                    $nuevoEstadoLote = 'Financiamiento';
                } else {
                    $nuevoEstadoLote = 'Reservado';
                }
            }
            
            $stmtLote = $conn->prepare("
                UPDATE lotes 
                SET estado = ? 
                WHERE manzana = ? AND lote = ?
            ");
            
            $stmtLote->bind_param("sss", $nuevoEstadoLote, $cliente['manzana'], $cliente['lote']);
            $resultadoLote = $stmtLote->execute();
            $stmtLote->close();
            
            if ($resultadoLote) {
                if (isset($nuevoEstadoCliente)) {
                    $stmtUpdateCliente = $conn->prepare("UPDATE clientes SET estado = ? WHERE id = ?");
                    $stmtUpdateCliente->bind_param("si", $nuevoEstadoCliente, $clienteId);
                    $stmtUpdateCliente->execute();
                    $stmtUpdateCliente->close();
                }
                
                error_log("✅ SYNC: Lote {$cliente['manzana']}-{$cliente['lote']} -> $nuevoEstadoLote (Pagado: S/. $totalPagado de S/. $precioLote)");
                return true;
            }
            
            return false;
            
        } catch (Exception $e) {
            error_log("❌ Error en sincronización: " . $e->getMessage());
            return false;
        }
    }

    function notificarCambioDashboard($manzana, $lote, $estadoAnterior, $estadoNuevo) {
        error_log("📊 DASHBOARD UPDATE: Lote $manzana-$lote cambió de '$estadoAnterior' a '$estadoNuevo'");
        return true;
    }

    function obtenerTotalPagadoPorCliente($clienteLotelId, $conn) {
    $filtroAsesor = obtenerFiltroAsesor($conn);
    $stmtTotalPagado = $conn->prepare("
        SELECT 
            COALESCE(SUM(CASE WHEN p.es_reserva = 1 THEN p.monto ELSE 0 END), 0) as total_reserva,
            COALESCE(SUM(CASE WHEN p.es_pago_inicial = 1 THEN p.monto ELSE 0 END), 0) as total_inicial,
            COALESCE(SUM(CASE WHEN p.es_reserva = 0 AND p.es_pago_inicial = 0 THEN p.monto ELSE 0 END), 0) as total_cuotas
        FROM pagos p
        INNER JOIN clientes c ON p.cliente_lote_id = c.id
        WHERE p.cliente_lote_id = ? $filtroAsesor
    ");
        
        $stmtTotalPagado->bind_param("i", $clienteLotelId);
        $stmtTotalPagado->execute();
        $resultado = $stmtTotalPagado->get_result();
        $totales = $resultado->fetch_assoc();
        $stmtTotalPagado->close();
        
        return [
            'total_reserva' => floatval($totales['total_reserva']),
            'total_inicial' => floatval($totales['total_inicial']),
            'total_cuotas' => floatval($totales['total_cuotas']),
            'total_pagado' => floatval($totales['total_reserva']) + floatval($totales['total_inicial']) + floatval($totales['total_cuotas'])
        ];
    }

    if (isset($_POST['registrar_pago']) && $tableClientes->num_rows > 0 && $tablePagos->num_rows > 0) {
        if (isset($_POST['tipo_comprobante_emitir']) && $_POST['tipo_comprobante_emitir'] == '01') {
            $rucCliente = isset($_POST['cliente_ruc']) ? trim($_POST['cliente_ruc']) : '';
            $razonSocial = isset($_POST['cliente_razon_social']) ? trim($_POST['cliente_razon_social']) : '';
            $direccionFiscal = isset($_POST['cliente_direccion_fiscal']) ? trim($_POST['cliente_direccion_fiscal']) : '';
            $departamentoFiscal = isset($_POST['cliente_departamento_fiscal']) ? trim($_POST['cliente_departamento_fiscal']) : 'JUNIN';
            $provinciaFiscal = isset($_POST['cliente_provincia_fiscal']) ? trim($_POST['cliente_provincia_fiscal']) : 'HUANCAYO';
            $distritoFiscal = isset($_POST['cliente_distrito_fiscal']) ? trim($_POST['cliente_distrito_fiscal']) : 'SICAYA';
            $ubigeoFiscal = isset($_POST['cliente_ubigeo_fiscal']) ? trim($_POST['cliente_ubigeo_fiscal']) : '120104';
            
            if (empty($rucCliente) || strlen($rucCliente) != 11) {
                $error = "⚠️ ERROR: El RUC debe tener 11 dígitos para emitir Factura";
            } else if (empty($razonSocial)) {
                $error = "⚠️ ERROR: Debe ingresar la Razón Social para emitir Factura";
            } else if (empty($direccionFiscal)) {
                $error = "⚠️ ERROR: Debe ingresar la Dirección Fiscal para emitir Factura";
            }
        }
        $cliente_dni = mysqli_real_escape_string($conn, $_POST['cliente_dni']);
        $cliente_lote_id = isset($_POST['cliente_lote_id']) ? intval($_POST['cliente_lote_id']) : 0;
        $fecha_pago = mysqli_real_escape_string($conn, $_POST['fecha_pago']);
        
        $fecha_inicio = $fecha_pago;
        $fecha_obj = new DateTime($fecha_pago);
        $fecha_obj->modify('+1 month');
        $fecha_final = $fecha_obj->format('Y-m-d');
        
        $monto = isset($_POST['monto']) ? floatval($_POST['monto']) : 0;
        $estado_pago = mysqli_real_escape_string($conn, $_POST['estado']);
        $pago_inicial = isset($_POST['pago_inicial']) ? floatval($_POST['pago_inicial']) : 0;
        $monto_reserva = isset($_POST['monto_reserva']) ? floatval($_POST['monto_reserva']) : 0;
        $numero_cuotas = isset($_POST['numero_cuotas']) ? intval($_POST['numero_cuotas']) : 12;
        $tasa_interes_post  = isset($_POST['tasa_interes']) ? floatval($_POST['tasa_interes']) : null;
        $plazo_meses_post   = isset($_POST['plazo_meses'])  ? intval($_POST['plazo_meses'])   : null;
        
        $permitir_monto_cero = ($estado_pago == "contado" || 
                            ($estado_pago == "financiado" && $pago_inicial > 0) || 
                            ($estado_pago == "reservado" && $monto_reserva > 0));
        
        if ($monto <= 0 && !$permitir_monto_cero) {
            $error = "Por favor ingrese un monto válido mayor a cero.";
        } else {
            $notas = isset($_POST['notas']) ? mysqli_real_escape_string($conn, $_POST['notas']) : '';
            
            if ($cliente_lote_id > 0) {
                $checkCliente = $conn->prepare("SELECT * FROM clientes WHERE id = ? LIMIT 1");
                $checkCliente->bind_param("i", $cliente_lote_id);
            } else {
                $checkCliente = $conn->prepare("SELECT * FROM clientes WHERE dni = ? LIMIT 1");
                $checkCliente->bind_param("s", $cliente_dni);
            }
            
            $checkCliente->execute();
            $resultadoCliente = $checkCliente->get_result();
            
            if ($resultadoCliente->num_rows == 0) {
                $error = "No se encontró el lote seleccionado.";
                $checkCliente->close();
            } else {
                $clienteData = $resultadoCliente->fetch_assoc();
                $cliente_dni = $clienteData['dni'];
                $cliente_lote_id = $clienteData['id'];
                
                // Inicializar TODAS las variables necesarias
                $es_pago_inicial = 0;
                $es_reserva = 0;
                $montoEfectivo = $monto;
                $estado_pago_final = $estado_pago;
                $estadoClienteNuevo = $estado_pago;
                $nuevaCuotaMensual = $clienteData['cuota_mensual'];
                $actualizarCuotaMensual = false;
                $registrarPagoEfectivo = null;
                $regenerarCronograma = false;
                
                // Variables de pagos previos
                $pagosPreviosReserva = 0;
                $pagosPreviosIniciales = 0;
                
                switch ($estado_pago) {
                    case "financiado":
                        $estadoClienteNuevo = "financiamiento";
                        
                        $pagosAnteriores = obtenerTotalPagadoPorCliente($cliente_lote_id, $conn);
                        $pagosPreviosReserva = $pagosAnteriores['total_reserva'];
                        $pagosPreviosIniciales = $pagosAnteriores['total_inicial'];
                        
                        if ($pago_inicial > 0) {
                            $pagoInicialTotal = $pago_inicial + $pagosPreviosReserva + $pagosPreviosIniciales;
                            
                            $notas = "Pago inicial: S/. " . number_format($pago_inicial, 2, '.', ',');
                            
                            if ($pagosPreviosReserva > 0) {
                                $notas .= " (incluye reserva previa: S/. " . number_format($pagosPreviosReserva, 2, '.', ',') . ")";
                            }
                            
                            if ($pagosPreviosIniciales > 0) {
                                $notas .= " (incluye inicial previo: S/. " . number_format($pagosPreviosIniciales, 2, '.', ',') . ")";
                            }
                            
                            $notas .= ". " . $_POST['notas'];
                            $es_pago_inicial = 1;
                            $montoEfectivo = $pago_inicial;
                            $registrarPagoEfectivo = $pago_inicial;
                            
                            $montoRestante = $clienteData['precio_lote'] - $pagoInicialTotal;
                            $nuevaCuotaMensual = round($montoRestante / $numero_cuotas, 2);
                            
                            error_log("FINANCIADO CON RESERVA PREVIA: precio_lote={$clienteData['precio_lote']}, reserva_previa=$pagosPreviosReserva, pago_inicial_nuevo=$pago_inicial, total_inicial=$pagoInicialTotal, nueva_cuota=$nuevaCuotaMensual");
                            
                        } else {
                            if ($pagosPreviosReserva > 0) {
                                $pagoInicialTotal = $pagosPreviosReserva + $pagosPreviosIniciales;
                                $montoRestante = $clienteData['precio_lote'] - $pagoInicialTotal;
                                
                                $cuotaSugerida = round($montoRestante / $numero_cuotas, 2);
                                
                                if ($monto > 0 && $monto != $cuotaSugerida) {
                                    $nuevaCuotaMensual = $monto;
                                    $notas = "Cambio a financiamiento. Cuota manual: S/. " . number_format($monto, 2, '.', ',') . 
                                            " (considera reserva: S/. " . number_format($pagosPreviosReserva, 2, '.', ',') . "). ";
                                } else {
                                    $nuevaCuotaMensual = $cuotaSugerida;
                                    $notas = "Cambio a financiamiento. Cuota automatica: S/. " . number_format($cuotaSugerida, 2, '.', ',') . 
                                            " (considera reserva: S/. " . number_format($pagosPreviosReserva, 2, '.', ',') . "). ";
                                }
                                
                                $montoEfectivo = 0;
                                $registrarPagoEfectivo = $nuevaCuotaMensual;
                                
                                error_log("CAMBIO DE RESERVADO A FINANCIADO: reserva_previa=$pagosPreviosReserva, cuota_nueva=$nuevaCuotaMensual");
                                
                            } else {
                                $notas = "Cambio a modalidad financiamiento. Cuota: S/. " . number_format($monto, 2, '.', ',') . ". ";
                                $montoEfectivo = 0;
                                $registrarPagoEfectivo = $monto;
                                $nuevaCuotaMensual = $monto;
                            }
                        }
                        
                        $actualizarCuotaMensual = true;
                        break;
                        
                    case "reservado":
                        if ($monto_reserva > 0) {
                            $notas = "Monto de reserva: S/. " . number_format($monto_reserva, 2, '.', ',') . ". " . $notas;
                            $es_reserva = 1;
                            $montoEfectivo = $monto_reserva;
                            $monto = $monto_reserva;
                            $estadoClienteNuevo = "reservado";
                            
                            $nuevaCuotaMensual = 0;
                            $actualizarCuotaMensual = true;
                        }
                        break;
                        
                    case "contado":
                        $notas = "Pago al contado. " . $notas;
                        $estado_pago_final = "pagado";
                        $estadoClienteNuevo = "pagado";
                        
                        $montoEfectivo = ($monto == 0) ? $clienteData['precio_lote'] : $monto;
                        $monto = $montoEfectivo;
                        
                        $nuevaCuotaMensual = $clienteData['precio_lote'];
                        $actualizarCuotaMensual = true;
                        
                        error_log("DEBUG - Contado: precio_lote={$clienteData['precio_lote']}, nueva_cuota=$nuevaCuotaMensual");
                        break;
                        
                    case "ajuste_cuota":
                        $estadoClienteNuevo = $clienteData['estado'];
                        $notas = "Ajuste de cuota mensual de S/. " . number_format($clienteData['cuota_mensual'], 2, '.', ',') . " a S/. " . number_format($monto, 2, '.', ',') . ". " . $notas;
                        $montoEfectivo = 0;
                        $registrarPagoEfectivo = $monto;
                        $nuevaCuotaMensual = $monto;
                        $actualizarCuotaMensual = true;
                        $regenerarCronograma = true;
                        
                        error_log("DEBUG - Ajuste cuota: de {$clienteData['cuota_mensual']} a $nuevaCuotaMensual");
                        break;
                        
                    case "pagado":
                        $estadoClienteNuevo = "financiamiento";
                        
                        $nuevaCuotaMensual = $clienteData['cuota_mensual'];
                        $actualizarCuotaMensual = false;
                        
                        $montoEfectivo = $monto;
                        
                        error_log("DEBUG - Pago regular: manteniendo cuota=$nuevaCuotaMensual, monto_pago=$montoEfectivo");
                        break;
                    case "amortizacion":
                        // Abono a capital: reduce la deuda restante directamente
                        $estadoClienteNuevo = "amortizado";
                        $deuda_actual = $clienteData['precio_lote'] - $clienteData['total_pagado'];
                        $deuda_restante = max(0, $deuda_actual - $monto);
                        $pct_avance = $clienteData['precio_lote'] > 0 ? round(($clienteData['total_pagado'] + $monto) / $clienteData['precio_lote'] * 100, 1) : 0;
                        $notas_usuario = $notas ? trim($notas) : '';
                        $notas  = "AMORTIZACIÓN DE CAPITAL\n";
                        $notas .= "  Abono realizado  : S/ " . number_format($monto, 2, '.', ',') . "\n";
                        $notas .= "  Deuda anterior   : S/ " . number_format($deuda_actual, 2, '.', ',') . "\n";
                        $notas .= "  Saldo restante   : S/ " . number_format($deuda_restante, 2, '.', ',') . "\n";
                        $notas .= "  Avance total     : " . $pct_avance . "% del lote";
                        if ($notas_usuario) $notas .= "\n  Nota             : " . $notas_usuario;
                        $montoEfectivo = $monto;
                        $nuevaCuotaMensual = $clienteData['cuota_mensual'];
                        $actualizarCuotaMensual = false;
                        error_log("DEBUG - Amortización: monto=$monto, deuda_anterior=$deuda_actual, saldo_restante=$deuda_restante");
                        break;
                }
                
                $nuevoTotalPagado = $clienteData['total_pagado'] + $montoEfectivo;
                $nuevoRestante = max(0, $clienteData['precio_lote'] - $nuevoTotalPagado);
                
                if ($nuevoTotalPagado >= $clienteData['precio_lote']) {
                    $estadoClienteNuevo = 'pagado';
                    $nuevaCuotaMensual = $clienteData['precio_lote'];
                    $actualizarCuotaMensual = true;
                }
                
                // Guardar tasa/plazo si vienen del formulario de financiado
                if ($tasa_interes_post !== null && $estado_pago === 'financiado') {
                    $conn->query("UPDATE clientes SET tasa_interes = $tasa_interes_post, plazo_meses = " . ($plazo_meses_post ?? $numero_cuotas) . " WHERE id = $cliente_lote_id LIMIT 1");
                }
                if ($actualizarCuotaMensual) {
                    $updateCliente = $conn->prepare("UPDATE clientes SET total_pagado = ?, precio_restante = ?, cuota_mensual = ?, estado = ? WHERE id = ?");
                    $updateCliente->bind_param("dddsi", $nuevoTotalPagado, $nuevoRestante, $nuevaCuotaMensual, $estadoClienteNuevo, $cliente_lote_id);
                    error_log("SUCCESS - Actualizando cliente con nueva cuota: ID=$cliente_lote_id, cuota_mensual=$nuevaCuotaMensual");
                } else {
                    $updateCliente = $conn->prepare("UPDATE clientes SET total_pagado = ?, precio_restante = ?, estado = ? WHERE id = ?");
                    $updateCliente->bind_param("ddsi", $nuevoTotalPagado, $nuevoRestante, $estadoClienteNuevo, $cliente_lote_id);
                    error_log("SUCCESS - Actualizando cliente SIN cambiar cuota: ID=$cliente_lote_id, cuota_actual={$clienteData['cuota_mensual']}");
                }
                
                if (!$updateCliente->execute()) {
                    $error = "Error al actualizar el cliente: " . $updateCliente->error;
                    error_log("ERROR - Update cliente fallo: " . $updateCliente->error);
                } else {
                    if (isset($regenerarCronograma) && $regenerarCronograma === true && $clienteData['numero_cuotas'] > 0) {
                        $fechaInicioRegen = date('Y-m-d');
                        generarCronograma(
                            $cliente_dni, 
                            $clienteData['numero_cuotas'], 
                            0,
                            $fechaInicioRegen, 
                            $cliente_lote_id, 
                            $conn
                        );
                        $mensaje .= " Cronograma regenerado con nueva cuota mensual.";
                    }
                    
                    
                    
                    // LÍNEA 288
    $montoParaRegistrar = isset($registrarPagoEfectivo) && $registrarPagoEfectivo !== null ? $registrarPagoEfectivo : $monto;
    // ✅ VALIDACIÓN: Verificar si ya existe comprobante para este pago (ASESORES)
    if (isset($_POST['tipo_comprobante_emitir']) && $_POST['tipo_comprobante_emitir'] != '') {
        $rol_usuario = isset($_SESSION['rol']) ? $_SESSION['rol'] : 'asesor';
        
        // Solo validar para asesores (no gerentes, admin, dueños)
        if (!in_array($rol_usuario, ['gerencia', 'dueño', 'admin', 'administracion'])) {
            // Verificar si este pago YA tiene un comprobante
            $stmtVerificar = $conn->prepare("
                SELECT COUNT(*) as total 
                FROM comprobantes_electronicos 
                WHERE pago_id = ?
            ");
            
            if ($stmtVerificar) {
                $stmtVerificar->bind_param("i", $pagoId);
                $stmtVerificar->execute();
                $resultVerif = $stmtVerificar->get_result();
                $yaExiste = $resultVerif->fetch_assoc()['total'];
                $stmtVerificar->close();
                
                if ($yaExiste > 0) {
                    $error = "⚠️ ERROR: Este pago ya tiene un comprobante emitido. Los asesores no pueden emitir comprobantes duplicados.";
                    error_log("❌ ASESOR {$_SESSION['usuario']} intentó emitir comprobante duplicado para pago ID $pagoId");
                    
                    // Saltar la generación del comprobante
                    goto fin_generacion_comprobante;
                }
            }
        }
    }

    // ✅ PREPARAR DATOS PARA GUARDAR EN PAGOS
    $tipoOpFactura = isset($_POST['tipo_operacion_factura']) ? $_POST['tipo_operacion_factura'] : null;
    $tipoOpBoleta = isset($_POST['tipo_operacion_boleta']) ? $_POST['tipo_operacion_boleta'] : null;
    $tipoExoFact = isset($_POST['tipo_exoneracion']) ? $_POST['tipo_exoneracion'] : null;
    $tipoExoBol = isset($_POST['tipo_exoneracion_boleta']) ? $_POST['tipo_exoneracion_boleta'] : null;

    // ✅ DEFINIR VARIABLES ADICIONALES PARA EVITAR WARNINGS
    $tipoOperacionFactura = $tipoOpFactura;
    $tipoOperacionBoleta = $tipoOpBoleta;
    $tipoExoneracion = $tipoExoFact;
    $tipoExoneracionBoleta = $tipoExoBol;

    error_log("💾 GUARDANDO PAGO - Factura Op: $tipoOpFactura | Boleta Op: $tipoOpBoleta | Exo Fact: $tipoExoFact | Exo Bol: $tipoExoBol");

    // Modificar el INSERT para incluir estos campos
    $stmtPago = $conn->prepare("INSERT INTO pagos 
        (cliente_dni, cliente_lote_id, fecha_pago, fecha_inicio, fecha_final, monto, estado, notas, 
        es_pago_inicial, es_reserva, tipo_operacion_factura, tipo_operacion_boleta, tipo_exoneracion, tipo_exoneracion_boleta) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");

    if ($stmtPago === false) {
        $error = "Error al preparar la consulta de insercion: " . $conn->error;
    } else {
        $stmtPago->bind_param("sisssdssiissss", 
            $cliente_dni, 
            $cliente_lote_id, 
            $fecha_pago, 
            $fecha_inicio, 
            $fecha_final, 
            $montoParaRegistrar, 
            $estado_pago_final, 
            $notas, 
            $es_pago_inicial, 
            $es_reserva,
            $tipoOpFactura,
            $tipoOpBoleta,
            $tipoExoFact,
            $tipoExoBol
        );
        
        if ($stmtPago->execute()) {
        
                            $pagoId = $conn->insert_id;

    // Guardar documentos adjuntos (múltiples) si se subieron en el formulario
    if (isset($_FILES['doc_adjunto']) && is_array($_FILES['doc_adjunto']['name'])) {
        $uploadDirDoc = __DIR__ . '/uploads/comprobantes_manuales/';
        if (!is_dir($uploadDirDoc)) mkdir($uploadDirDoc, 0777, true);
        $allowedDoc = ['pdf', 'jpg', 'jpeg', 'png', 'webp'];
        $stmtDoc = $conn->prepare("INSERT INTO pago_archivos (pago_id, nombre_archivo) VALUES (?, ?)");
        if ($stmtDoc) {
            foreach ($_FILES['doc_adjunto']['name'] as $i => $origName) {
                if ($_FILES['doc_adjunto']['error'][$i] !== UPLOAD_ERR_OK) continue;
                $extDoc = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
                if (!in_array($extDoc, $allowedDoc) || $_FILES['doc_adjunto']['size'][$i] > 10 * 1024 * 1024) continue;
                $nombreDoc = 'pago_' . $pagoId . '_' . time() . '_' . $i . '.' . $extDoc;
                if (move_uploaded_file($_FILES['doc_adjunto']['tmp_name'][$i], $uploadDirDoc . $nombreDoc)) {
                    $stmtDoc->bind_param("is", $pagoId, $nombreDoc);
                    $stmtDoc->execute();
                }
            }
            $stmtDoc->close();
        }
    }

    // ✅ REGISTRO AUTOMÁTICO EN TABLA INGRESOS
    $conceptoIngreso = match($estado_pago) {
        'financiado' => 'Pago inicial de financiamiento',
        'reservado'  => 'Reserva de lote',
        'contado'    => 'Pago al contado',
        default      => 'Cuota de financiamiento'
    };
    $conceptoIngreso .= ' - Cliente: ' . $cliente_dni . ' - Lote ID: ' . $cliente_lote_id;

    $stmtIngreso = $conn->prepare("
        INSERT INTO ingresos 
        (cliente_dni, cliente_lote_id, fecha_ingreso, concepto, monto, notas, pago_id, fecha_registro) 
        VALUES (?, ?, ?, ?, ?, ?, ?, NOW())
    ");
    if ($stmtIngreso) {
        $stmtIngreso->bind_param(
            "sissdsi",
            $cliente_dni,
            $cliente_lote_id,
            $fecha_pago,
            $conceptoIngreso,
            $montoParaRegistrar,
            $notas,
            $pagoId
        );
        $stmtIngreso->execute();
        $stmtIngreso->close();
    }
                            
                            if ($actualizarCuotaMensual) {
                                $mensaje = "Pago registrado con éxito. Cuota mensual actualizada a S/. " . number_format($nuevaCuotaMensual, 2, '.', ',');
                            } elseif ($estado_pago === 'amortizacion') {
                                $deuda_prev = $clienteData['precio_lote'] - $clienteData['total_pagado'];
                                $deuda_new  = max(0, $deuda_prev - $monto);
                                $mensaje = "✅ Amortización registrada. Abono: S/. " . number_format($monto, 2, '.', ',')
                                         . " | Saldo anterior: S/. " . number_format($deuda_prev, 2, '.', ',')
                                         . " | Saldo restante: S/. " . number_format($deuda_new, 2, '.', ',');
                            } else {
                                $mensaje = "Pago registrado con éxito.";
                            }
                            $pagoRegistrado = true;
                            if (isset($_POST['tipo_comprobante_emitir']) && $_POST['tipo_comprobante_emitir'] == 'nota_venta') {
        header("Location: nota_venta.php?cliente_id=" . $cliente_lote_id . "&pago_id=" . $pagoId);
        exit;
    }
                            
                            // GENERAR COMPROBANTE ELECTRÓNICO SI SE SOLICITA
    // GENERAR COMPROBANTE ELECTRÓNICO SI SE SOLICITA
    // GENERAR COMPROBANTE ELECTRÓNICO SI SE SOLICITA
    if (isset($_POST['tipo_comprobante_emitir']) && $_POST['tipo_comprobante_emitir'] != '') {
        $tipoComprobanteEmitir = $_POST['tipo_comprobante_emitir'];
        
        error_log("========================================");
        error_log("INICIO GENERACIÓN COMPROBANTE");
        error_log("Tipo: " . ($tipoComprobanteEmitir == '01' ? 'FACTURA' : 'BOLETA'));
        error_log("Pago ID: $pagoId");
        error_log("Cliente DNI: $cliente_dni");
        error_log("Monto: $montoParaRegistrar");
        error_log("========================================");
        
    // ✅ NUEVO: Detectar tipo de operación fiscal según tipo de comprobante
    $tipoOperacionFinal = 'con_igv'; // Por defecto
    $tipoExoneracion = '';

    if ($tipoComprobanteEmitir === '01') {
        // FACTURA: usar selectores de factura (sin cambios)
        $tipoOperacionFinal = isset($_POST['tipo_operacion_factura']) ? $_POST['tipo_operacion_factura'] : 'con_igv';
        $tipoExoneracion = isset($_POST['tipo_exoneracion']) ? $_POST['tipo_exoneracion'] : '';
        
        error_log("📄 FACTURA - Tipo operación: $tipoOperacionFinal | Exoneración: $tipoExoneracion");
        
    } else if ($tipoComprobanteEmitir === '03') {
        // ✅ BOLETA: usar selectores de boleta (NUEVO)
        $tipoOperacionFinal = isset($_POST['tipo_operacion_boleta']) ? $_POST['tipo_operacion_boleta'] : 'con_igv';
        $tipoExoneracion = isset($_POST['tipo_exoneracion_boleta']) ? $_POST['tipo_exoneracion_boleta'] : '';
        
        error_log("🧾 BOLETA - Tipo operación: $tipoOperacionFinal | Exoneración: $tipoExoneracion");
    }
        
    // ✅ CALCULAR TOTALES SEGÚN TIPO DE OPERACIÓN (para boletas y facturas)
    $totalGravadas = 0;
    $totalExoneradas = 0;
    $totalInafectas = 0;
    $totalGratuitas = 0;
    $igvMonto = 0;
    $subtotalBase = 0;
    $totalFinal = $montoParaRegistrar;

    if ($tipoOperacionFinal === 'con_igv') {
        // CON IGV: el monto incluye impuesto
        $totalFinal = $montoParaRegistrar;
        $subtotalBase = round($totalFinal / 1.18, 2);
        $igvMonto = round($totalFinal - $subtotalBase, 2);
        $totalGravadas = $subtotalBase;
        $totalExoneradas = 0;
        
        error_log("📊 CON IGV: Base=$subtotalBase, IGV=$igvMonto, Total=$totalFinal");
        
    } elseif ($tipoOperacionFinal === 'sin_igv') {
        // SIN IGV: determinar si es exonerado, inafecto o gratuito
        $subtotalBase = $montoParaRegistrar;
        $igvMonto = 0;
        $totalFinal = $montoParaRegistrar;
        $totalGravadas = 0;
        
        if ($tipoExoneracion === 'exonerado') {
            $totalExoneradas = $subtotalBase;
            $totalInafectas = 0;
            $totalGratuitas = 0;
        } elseif ($tipoExoneracion === 'inafecto') {
            $totalExoneradas = 0;
            $totalInafectas = $subtotalBase;
            $totalGratuitas = 0;
        } elseif ($tipoExoneracion === 'gratuito') {
            $totalExoneradas = 0;
            $totalInafectas = 0;
            $totalGratuitas = $subtotalBase;
        } else {
            // Por defecto, considerar como exonerado
            $totalExoneradas = $subtotalBase;
        }
        
        error_log("📊 SIN IGV: Tipo=$tipoExoneracion, Exonerado=$totalExoneradas, Inafecto=$totalInafectas, Gratuito=$totalGratuitas");
        
    } elseif ($tipoOperacionFinal === 'exportacion') { 
            // EXPORTACIÓN: sin impuestos
            $subtotalBase = $montoParaRegistrar;
            $igvMonto = 0;
            $totalFinal = $montoParaRegistrar;
            $totalGravadas = 0;
            $totalExoneradas = 0;
            $totalInafectas = 0;
            $totalGratuitas = 0;
            // Para exportación se usa otro campo pero lo dejamos en 0
            
            error_log("📊 FACTURA EXPORTACIÓN: Total=$totalFinal (sin impuestos)");
        }
        
        // Preparar datos del cliente para facturación
        if ($tipoComprobanteEmitir == '01') {
            // Validar que existan los datos de facturación
            if (!isset($_POST['cliente_ruc']) || empty($_POST['cliente_ruc'])) {
                $mensaje .= " | ⚠️ ADVERTENCIA: Faltan datos para Factura. Se emitirá Boleta.";
                $tipoComprobanteEmitir = '03';
            } else {
                // ✅ NUEVO: Guardar también el tipo de operación fiscal
                if (isset($_POST['guardar_datos_facturacion'])) {
                    $stmtUpdateFacturacion = $conn->prepare("
                        UPDATE clientes 
                        SET ruc = ?, 
                            razon_social = ?, 
                            direccion_fiscal = ?,
                            departamento_fiscal = ?,
                            provincia_fiscal = ?,
                            distrito_fiscal = ?,
                            ubigeo_fiscal = ?,
                            ciudad_fiscal = ?,
                            pais_fiscal = ?,
                            tipo_operacion_fiscal = ?,
                            tipo_exoneracion = ?
                        WHERE id = ?
                    ");
                    
                    $rucTemp = $_POST['cliente_ruc'];
                    $razonTemp = $_POST['cliente_razon_social'];
                    $dirFiscalTemp = $_POST['cliente_direccion_fiscal'];
                    $deptTemp = $_POST['cliente_departamento_fiscal'];
                    $provTemp = $_POST['cliente_provincia_fiscal'];
                    $distTemp = $_POST['cliente_distrito_fiscal'];
                    $ubiTemp = $_POST['cliente_ubigeo_fiscal'];
                    $ciudadTemp = isset($_POST['cliente_ciudad_fiscal']) ? $_POST['cliente_ciudad_fiscal'] : '';
                    $paisTemp = isset($_POST['cliente_pais_fiscal']) ? $_POST['cliente_pais_fiscal'] : 'PE';
                    $tipoOpTemp = $tipoOpFactura;         // ✅ CORREGIDA
        $tipoExoTemp = $tipoExoFact;          // ✅ CORREGIDA
                    
                    $stmtUpdateFacturacion->bind_param(
                        "sssssssssssi", 
                        $rucTemp,
                        $razonTemp,
                        $dirFiscalTemp,
                        $deptTemp,
                        $provTemp,
                        $distTemp,
                        $ubiTemp,
                        $ciudadTemp,
                        $paisTemp,
                        $tipoOpTemp,
                        $tipoExoTemp,
                        $cliente_lote_id
                    );
                    
                    $stmtUpdateFacturacion->execute();
                    $stmtUpdateFacturacion->close();
                    
                    error_log("✅ Datos de facturación guardados en perfil del cliente");
                }
                
                // Actualizar datos del cliente para el comprobante
                $clienteData['ruc'] = $_POST['cliente_ruc'];
                $clienteData['razon_social'] = $_POST['cliente_razon_social'];
                $clienteData['direccion_fiscal'] = $_POST['cliente_direccion_fiscal'];
                $clienteData['departamento_fiscal'] = $_POST['cliente_departamento_fiscal'];
                $clienteData['provincia_fiscal'] = $_POST['cliente_provincia_fiscal'];
                $clienteData['distrito_fiscal'] = $_POST['cliente_distrito_fiscal'];
                $clienteData['ubigeo_fiscal'] = $_POST['cliente_ubigeo_fiscal'];
                $clienteData['ciudad_fiscal'] = isset($_POST['cliente_ciudad_fiscal']) ? $_POST['cliente_ciudad_fiscal'] : '';
                $clienteData['pais_fiscal'] = isset($_POST['cliente_pais_fiscal']) ? $_POST['cliente_pais_fiscal'] : 'PE';
                $clienteData['tipo_documento'] = '6';
            }
        }
        
    // ✅ PREPARAR ARRAY CON TODOS LOS DATOS (incluyendo totales calculados)
    $datosPago = array(
        'monto' => $totalFinal,
        'monto_original' => $montoParaRegistrar,
        'fecha_pago' => $fecha_pago,
        'notas' => $notas,
        'tipo_comprobante' => $tipoComprobanteEmitir,
        
        // ✅ NUEVOS CAMPOS DE TOTALES
        'total_gravadas' => $totalGravadas,
        'total_exoneradas' => $totalExoneradas,
        'total_inafectas' => $totalInafectas,
        'total_gratuitas' => $totalGratuitas,
        'subtotal_base' => $subtotalBase,
        'igv_comprobante' => $igvMonto,
        'porcentaje_igv' => ($totalGravadas > 0) ? '18.00' : '0.00',
        
        // 🔥 CORRECCIÓN: Usar los valores correctos según el tipo de comprobante
        'tipo_operacion_factura' => ($tipoComprobanteEmitir === '01') ? $tipoOperacionFinal : null,
        'tipo_operacion_boleta' => ($tipoComprobanteEmitir === '03') ? $tipoOperacionFinal : null,
        'tipo_exoneracion' => $tipoExoneracion,
        'tipo_exoneracion_boleta' => ($tipoComprobanteEmitir === '03') ? $tipoExoneracion : null
    );
        
        error_log("📦 Datos preparados para SUNAT:");
        error_log(json_encode($datosPago, JSON_PRETTY_PRINT));
        
        $resultadoComprobante = generarComprobanteElectronico($datosPago, $clienteData, $conn);
        
        error_log("RESPUESTA COMPLETA DE SUNAT:");
        error_log(print_r($resultadoComprobante, true));
        
        $serieComprobante = ($tipoComprobanteEmitir == '01') ? 'F001' : 'B001';
        $numeroComp = obtenerSiguienteNumero($conn, $serieComprobante, $tipoComprobanteEmitir);
        
        error_log("Número obtenido para guardar: $numeroComp");
        error_log("Serie: $serieComprobante");
        
        $hashCpe = isset($resultadoComprobante['hash']) ? $resultadoComprobante['hash'] : '';
        $xmlPath = isset($resultadoComprobante['ruta_xml']) ? $resultadoComprobante['ruta_xml'] : '';
        $cdrPath = isset($resultadoComprobante['ruta_cdr']) ? $resultadoComprobante['ruta_cdr'] : '';
        $pdfPath = isset($resultadoComprobante['ruta_pdf']) ? $resultadoComprobante['ruta_pdf'] : '';
        $estadoSunat = 'PROCESADO';
        $codigoResp = isset($resultadoComprobante['sunat_respuesta_codigo']) ? $resultadoComprobante['sunat_respuesta_codigo'] : 'N/A';
        $descripResp = isset($resultadoComprobante['sunat_respuesta_descripcion']) ? $resultadoComprobante['sunat_respuesta_descripcion'] : 'Sin respuesta';
        
        if (!$conn || $conn->connect_error) {
            error_log("ERROR: Conexión a BD perdida");
            $error .= " Error: conexión a base de datos perdida";
        } else {
            $sql = "INSERT INTO comprobantes_electronicos 
                    (pago_id, tipo_comprobante, serie_comprobante, numero_comprobante, 
                    fecha_emision, cliente_dni, monto_total, hash_cpe, xml_path, 
                    cdr_path, pdf_path, estado_sunat, codigo_respuesta, descripcion_respuesta) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            
            $stmtComprobante = $conn->prepare($sql);
            
            if ($stmtComprobante === false) {
                error_log("ERROR PREPARE: " . $conn->error);
                $error .= " Error al preparar INSERT: " . $conn->error;
            } else {
                $bindResult = $stmtComprobante->bind_param(
                    "isssssdsssssss", 
                    $pagoId, 
                    $tipoComprobanteEmitir,
                    $serieComprobante, 
                    $numeroComp, 
                    $fecha_pago,
                    $cliente_dni, 
                    $totalFinal, // ✅ USAR EL TOTAL FINAL CALCULADO
                    $hashCpe, 
                    $xmlPath, 
                    $cdrPath, 
                    $pdfPath,
                    $estadoSunat, 
                    $codigoResp, 
                    $descripResp
                );
                
                if ($bindResult === false) {
                    error_log("ERROR BIND_PARAM: " . $stmtComprobante->error);
                    $error .= " Error al vincular parámetros: " . $stmtComprobante->error;
                } else {
                    $executeResult = $stmtComprobante->execute();
                    
                    if ($executeResult === false) {
                        error_log("ERROR EXECUTE: " . $stmtComprobante->error);
                        $error .= " Error al ejecutar INSERT: " . $stmtComprobante->error;
                    } else {
                        $idInsertado = $conn->insert_id;
                        error_log("SUCCESS! ID insertado: $idInsertado");
                        
                        $tipoTexto = ($tipoComprobanteEmitir == '01') ? 'Factura' : 'Boleta';
                        
                        // ✅ MOSTRAR INFORMACIÓN DEL TIPO DE OPERACIÓN
                        $infoAdicional = '';
                        if ($tipoComprobanteEmitir == '01' && $tipoOperacionFactura !== 'con_igv') {
                            if ($tipoOperacionFactura === 'sin_igv') {
                                $infoAdicional = " (SIN IGV - " . strtoupper($tipoExoneracion) . ")";
                            } elseif ($tipoOperacionFactura === 'exportacion') {
                                $infoAdicional = " (EXPORTACIÓN)";
                            }
                        }
                        
                        $mensaje .= " $tipoTexto guardada: $serieComprobante-$numeroComp$infoAdicional (ID: $idInsertado)";
                        
                        // ✅ PDF disponible para generación bajo demanda
                        $urlPDF = "boletacobranzaamelia.php?id=" . $idInsertado;
                        $mensaje .= " | 📄 <a href='$urlPDF' target='_blank' class='btn btn-sm btn-success'>Ver PDF</a>";
                        error_log("✅ Comprobante guardado. PDF disponible en: $urlPDF");
                    }
                }
                
                $stmtComprobante->close();
            }
        }
        
        error_log("========================================");
        error_log("FIN GENERACIÓN COMPROBANTE");
        error_log("========================================");
        fin_generacion_comprobante:

    }
                            if ($pagoRegistrado && isset($cliente_lote_id)) {
                                $stmtEstadoAnterior = $conn->prepare("SELECT estado FROM lotes WHERE manzana = ? AND lote = ?");
                                $stmtEstadoAnterior->bind_param("ss", $clienteData['manzana'], $clienteData['lote']);
                                $stmtEstadoAnterior->execute();
                                $resultEstadoAnterior = $stmtEstadoAnterior->get_result();
                                $estadoAnterior = $resultEstadoAnterior->num_rows > 0 ? 
                                                $resultEstadoAnterior->fetch_assoc()['estado'] : 'Desconocido';
                                $stmtEstadoAnterior->close();
                                
                                if (sincronizarLoteConPagoCompleto($cliente_lote_id, $conn)) {
                                    $stmtEstadoNuevo = $conn->prepare("SELECT estado FROM lotes WHERE manzana = ? AND lote = ?");
                                    $stmtEstadoNuevo->bind_param("ss", $clienteData['manzana'], $clienteData['lote']);
                                    $stmtEstadoNuevo->execute();
                                    $resultEstadoNuevo = $stmtEstadoNuevo->get_result();
                                    $estadoNuevo = $resultEstadoNuevo->num_rows > 0 ? 
                                                $resultEstadoNuevo->fetch_assoc()['estado'] : 'Desconocido';
                                    $stmtEstadoNuevo->close();
                                    
                                    if ($estadoAnterior !== $estadoNuevo) {
                                        notificarCambioDashboard($clienteData['manzana'], $clienteData['lote'], $estadoAnterior, $estadoNuevo);
                                        $mensaje .= " Estado del lote actualizado automaticamente: $estadoAnterior a $estadoNuevo";
                                    } else {
                                        $estadoMostrar = ($estado_pago === 'amortizacion') ? 'Amortizado' : $estadoNuevo;
                                        $mensaje .= " Estado del lote confirmado: $estadoMostrar";
                                    }
                                } else {
                                    $mensaje .= ($estado_pago === 'amortizacion')
                                        ? " Estado del cliente: Amortizado."
                                        : " No se pudo sincronizar el estado del lote automaticamente";
                                }
                            }
                            
                            if ($estadoClienteNuevo == "financiamiento" && $numero_cuotas > 0 && ($es_pago_inicial == 1 || $pagosPreviosReserva > 0)) {
                                $updateCuotas = $conn->prepare("UPDATE clientes SET numero_cuotas = ? WHERE id = ?");
                                $updateCuotas->bind_param("ii", $numero_cuotas, $cliente_lote_id);
                                $updateCuotas->execute();
                                $updateCuotas->close();
                                
                                generarCronograma($cliente_dni, $numero_cuotas, 0, $fecha_inicio, $cliente_lote_id, $conn);
                                
                                $mensaje .= " Cronograma generado considerando pagos previos de reserva.";
                            }
                        } else {
                            $error = "Error al registrar el pago: " . $stmtPago->error;
                        }
                        
                        $stmtPago->close();
                    }
                }
                
                $updateCliente->close();
                $checkCliente->close();
            }
        }
    }
    // ==================================================================================
    // PROCESAR EDICIÓN DE PAGO
    // ==================================================================================
    if (isset($_POST['guardar_edicion_pago'])) {
        $pago_id = intval($_POST['pago_id_editar']);
        $fecha_pago = mysqli_real_escape_string($conn, $_POST['edit_fecha_pago']);
        $monto = floatval($_POST['edit_monto_pago']);
        $edit_notas = trim($_POST['edit_notas'] ?? '');

        if ($pago_id > 0) {
            $stmtLeerPago = $conn->prepare("SELECT notas, cliente_lote_id FROM pagos WHERE id = ?");
            $stmtLeerPago->bind_param("i", $pago_id);
            $stmtLeerPago->execute();
            $rowPagoActual   = $stmtLeerPago->get_result()->fetch_assoc();
            $stmtLeerPago->close();
            $notasActuales   = $rowPagoActual['notas'] ?? '';
            $loteIdParaNotas = intval($rowPagoActual['cliente_lote_id'] ?? 0);

            $notasReconstruidas = null;
            if (strpos($notasActuales, 'AMORTIZACIÓN DE CAPITAL') !== false && $loteIdParaNotas > 0) {
                $notaUsuario = $edit_notas;
                $stmtPrecio = $conn->prepare("SELECT precio_lote FROM clientes WHERE id = ?");
                $stmtPrecio->bind_param("i", $loteIdParaNotas);
                $stmtPrecio->execute();
                $rowPrecio   = $stmtPrecio->get_result()->fetch_assoc();
                $stmtPrecio->close();
                $precioLote  = floatval($rowPrecio['precio_lote'] ?? 0);

                $stmtOtros = $conn->prepare("SELECT COALESCE(SUM(monto), 0) AS suma FROM pagos WHERE cliente_lote_id = ? AND id != ?");
                $stmtOtros->bind_param("ii", $loteIdParaNotas, $pago_id);
                $stmtOtros->execute();
                $rowOtros    = $stmtOtros->get_result()->fetch_assoc();
                $stmtOtros->close();
                $otrosPagos  = floatval($rowOtros['suma'] ?? 0);

                $deudaAnterior = $precioLote - $otrosPagos;
                $saldoRestante = $deudaAnterior - $monto;
                $avancePct     = $precioLote > 0 ? round(($otrosPagos + $monto) / $precioLote * 100, 1) : 0;

                $notasReconstruidas  = "AMORTIZACIÓN DE CAPITAL\n";
                $notasReconstruidas .= "  Abono realizado  : S/ " . number_format($monto, 2) . "\n";
                $notasReconstruidas .= "  Deuda anterior   : S/ " . number_format($deudaAnterior, 2) . "\n";
                $notasReconstruidas .= "  Saldo restante   : S/ " . number_format($saldoRestante, 2) . "\n";
                $notasReconstruidas .= "  Avance total     : " . $avancePct . "% del lote";
                if ($notaUsuario !== '') {
                    $notasReconstruidas .= "\n  Nota             : " . $notaUsuario;
                }
            }

            if ($notasReconstruidas !== null) {
                $stmtEditarPago = $conn->prepare("UPDATE pagos SET fecha_pago=?, monto=?, fecha_registro=?, notas=? WHERE id=?");
            } else {
                $stmtEditarPago = $conn->prepare("UPDATE pagos SET fecha_pago=?, monto=?, fecha_registro=?, notas=? WHERE id=?");
            }

            if ($stmtEditarPago === false) {
                $error .= "Error al preparar actualización: " . $conn->error;
            } else {
                if ($notasReconstruidas !== null) {
                    $stmtEditarPago->bind_param("sdssi",
                        $fecha_pago,
                        $monto,
                        $fecha_pago,
                        $notasReconstruidas,
                        $pago_id
                    );
                } else {
                    $stmtEditarPago->bind_param("sdssi",
                        $fecha_pago,
                        $monto,
                        $fecha_pago,
                        $edit_notas,
                        $pago_id
                    );
                }
                
                if ($stmtEditarPago->execute()) {
                    // ✅ ACTUALIZAR EN TABLA INGRESOS
                    $stmtActualizarIngreso = $conn->prepare("
                        UPDATE ingresos
                        SET fecha_ingreso = ?,
                            fecha_registro = ?,
                            monto = ?
                        WHERE pago_id = ?
                    ");
                    if ($stmtActualizarIngreso) {
                        $stmtActualizarIngreso->bind_param("ssdi",
                            $fecha_pago,
                            $fecha_pago,
                            $monto,
                            $pago_id
                        );
                        $stmtActualizarIngreso->execute();
                        $stmtActualizarIngreso->close();
                        $mensaje .= "✅ Pago e ingreso actualizados correctamente. ";
                    } else {
                        $mensaje .= "✅ Pago actualizado (sin ingreso vinculado). ";
                    }

                    // ✅ OBTENER cliente_lote_id del pago editado
                    $stmtGetLoteId = $conn->prepare("SELECT cliente_lote_id FROM pagos WHERE id = ?");
                    $stmtGetLoteId->bind_param("i", $pago_id);
                    $stmtGetLoteId->execute();
                    $resLoteId = $stmtGetLoteId->get_result()->fetch_assoc();
                    $stmtGetLoteId->close();
                    $clienteLoteIdEdit = intval($resLoteId['cliente_lote_id']);

                    if ($clienteLoteIdEdit > 0) {
                        $stmtSuma = $conn->prepare("SELECT COALESCE(SUM(monto), 0) as total FROM pagos WHERE cliente_lote_id = ?");
                        $stmtSuma->bind_param("i", $clienteLoteIdEdit);
                        $stmtSuma->execute();
                        $resSuma = $stmtSuma->get_result()->fetch_assoc();
                        $stmtSuma->close();
                        $nuevoTotal = floatval($resSuma['total']);

                        $stmtUpdateCliente = $conn->prepare("UPDATE clientes SET total_pagado = ?, precio_restante = precio_lote - ? WHERE id = ?");
                        $stmtUpdateCliente->bind_param("ddi", $nuevoTotal, $nuevoTotal, $clienteLoteIdEdit);
                        $stmtUpdateCliente->execute();
                        $stmtUpdateCliente->close();
                        error_log("✅ Cliente ID $clienteLoteIdEdit recalculado - total_pagado: $nuevoTotal");
                    }

                    error_log("✅ Pago ID $pago_id actualizado - fecha: $fecha_pago, monto: $monto");
                    header("Location: ameliacobranza.php?tab=registro&cliente_id=" . $clienteLoteIdEdit . "&success=edit");
                    exit;
                } else {
                    $error .= "Error al actualizar pago: " . $stmtEditarPago->error;
                }
                
                $stmtEditarPago->close();
            }
        }
    }
    // ==================================================================================
    // PROCESAR EMISIÓN DE NOTA DE CRÉDITO
    // ==================================================================================
    // ==================================================================================
    // PROCESAR EMISIÓN DE NOTA DE CRÉDITO
    // ==================================================================================
    if (isset($_POST['emitir_nota_credito'])) {
        $comprobanteId = intval($_POST['comprobante_id_nc']);
        $motivoCodigo = $_POST['motivo_nc'];
        $montoNota = floatval($_POST['monto_nc']);
        $descripcionMotivo = mysqli_real_escape_string($conn, $_POST['descripcion_nc']);
        
        // Obtener datos del comprobante original
        $stmtOriginal = $conn->prepare("
            SELECT ce.*, p.cliente_dni, p.cliente_lote_id
            FROM comprobantes_electronicos ce
            INNER JOIN pagos p ON ce.pago_id = p.id
            WHERE ce.id = ?
        ");
        $stmtOriginal->bind_param("i", $comprobanteId);
        $stmtOriginal->execute();
        $comprobanteOriginal = $stmtOriginal->get_result()->fetch_assoc();
        $stmtOriginal->close();
        
        if (!$comprobanteOriginal) {
            $error = "No se encontró el comprobante original";
        } else {
            // Obtener datos del cliente
            $stmtCliente = $conn->prepare("SELECT * FROM clientes WHERE id = ?");
            $stmtCliente->bind_param("i", $comprobanteOriginal['cliente_lote_id']);
            $stmtCliente->execute();
            $datosCliente = $stmtCliente->get_result()->fetch_assoc();
            $stmtCliente->close();
            
            // Calcular totales para la nota de crédito
            $totalGravadas = round($montoNota / 1.18, 2);
            $igvMonto = round($montoNota - $totalGravadas, 2);
            
            // ✅ DETERMINAR LA SERIE SEGÚN EL TIPO DE COMPROBANTE ORIGINAL
            $serieNotaCredito = '';
            if ($comprobanteOriginal['tipo_comprobante'] == '01') {
                $serieNotaCredito = 'FC01';
            } else if ($comprobanteOriginal['tipo_comprobante'] == '03') {
                $serieNotaCredito = 'BC01';
            }
            
            // ✅ PREPARAR DATA COMPLETA PARA SUNAT (FORMATO CORRECTO)
            $dataNota = array(
                // === DATOS DEL EMISOR (OBLIGATORIOS) ===
                "emisor_ruc" => EMISOR_RUC,
                "emisor_tipodoc" => "6",
                "emisor_nombre_comercial" => EMISOR_NOMBRE_COMERCIAL,
                "emisor_razon_social" => EMISOR_RAZON_SOCIAL,
                "emisor_ubigeo" => EMISOR_UBIGEO,
                "emisor_direccion" => EMISOR_DIRECCION,
                "emisor_departamento" => EMISOR_DEPARTAMENTO,
                "emisor_provincia" => EMISOR_PROVINCIA,
                "emisor_distrito" => EMISOR_DISTRITO,
                "emisor_codigopais" => "PE",
                "emisor_usuariosol" => EMISOR_USUARIO_SOL,
                "emisor_clavesol" => EMISOR_CLAVE_SOL,
                "emisor_pass_firma" => EMISOR_PASS_FIRMA,
                "emisor_tipoproceso" => EMISOR_TIPO_PROCESO,
                
                // === DATOS DEL COMPROBANTE ===
                "tipo_comprobante" => "07", // Nota de Crédito
                "serie_comprobante" => $serieNotaCredito,
                "numero_comprobante" => obtenerSiguienteNumero($conn, $serieNotaCredito, '07'),
                "fecha_comprobante" => date('Y-m-d'),
                "hora_comprobante" => date('H:i:s'),
                "codmoneda_comprobante" => "PEN",
                
                // === DATOS DEL CLIENTE ===
                "cliente_tipodocumento" => "1",
                "cliente_numerodocumento" => $datosCliente['dni'],
                "cliente_nombre" => $datosCliente['nombres'] . ' ' . $datosCliente['apellidos'],
                "cliente_direccion" => $datosCliente['direccion'] ?? '',
                "cliente_codigoubigeo" => "",
                "cliente_departamento" => "",
                "cliente_provincia" => "",
                "cliente_distrito" => "",
                "cliente_ciudad" => "",
                "cliente_pais" => "PE",
                
                // === TOTALES ===
                "txt_total_gravadas" => number_format($totalGravadas, 2, '.', ''),
                "txt_total_exoneradas" => "0.00",
                "txt_subtotal_comprobante" => number_format($totalGravadas, 2, '.', ''),
                "txt_igv_porcentaje" => "18.00",
                "txt_igv_comprobante" => number_format($igvMonto, 2, '.', ''),
                "txt_total_comprobante" => number_format($montoNota, 2, '.', ''),
                "txt_total_letras" => numeroALetras($montoNota),
                
                // === DATOS DE LA NOTA DE CRÉDITO ===
                "tipo_comprobante_modificado" => $comprobanteOriginal['tipo_comprobante'],
                "num_comprobante_modificado" => $comprobanteOriginal['serie_comprobante'] . '-' . $comprobanteOriginal['numero_comprobante'],
                "notacredito_motivo_id" => $motivoCodigo,
                "sustento_nc" => $descripcionMotivo,
                "observacion_documento" => $descripcionMotivo
            );
            
            // ✅ AGREGAR DETALLE DE LA NOTA
            $detalleNota = array(
                array(
                    "txtITEM" => "1",
                    "txtCODIGO_DET" => "NC001",
                    "txtDESCRIPCION_DET" => $descripcionMotivo,
                    "txtUNIDAD_MEDIDA_DET" => "NIU",
                    "txtCANTIDAD_DET" => "1",
                    "txtPRECIO_SIN_IGV_DET" => number_format($totalGravadas, 2, '.', ''),
                    "txtPRECIO_DET" => number_format($montoNota, 2, '.', ''),
                    "txtIMPORTE_DET" => number_format($totalGravadas, 2, '.', ''),
                    "txtPRECIO_TIPO_CODIGO" => "01",
                    "txtCOD_TIPO_OPERACION" => "10",
                    "txtIGV" => number_format($igvMonto, 2, '.', '')
                )
            );
            
            $dataNota['datadetalle'] = json_encode($detalleNota);
            
            error_log("===== ENVIANDO NOTA DE CRÉDITO A SUNAT =====");
            error_log("Serie: $serieNotaCredito");
            error_log("Modifica: " . $dataNota['num_comprobante_modificado']);
            error_log("Monto: $montoNota");
            error_log("Data completa: " . json_encode($dataNota, JSON_PRETTY_PRINT));
            
            // Enviar a SUNAT usando la misma lógica que procesarComprobanteSUNAT
            $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? "https" : "http";
            $domain = $_SERVER['HTTP_HOST'];
            $urlAPI = $protocol . "://" . $domain . "/controllers/procesar_data.php";
            
            $postData = http_build_query($dataNota);
            
            $ch = curl_init($urlAPI);
            curl_setopt($ch, CURLOPT_POST, 1);
            curl_setopt($ch, CURLOPT_POSTFIELDS, $postData);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_TIMEOUT, 60);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            
            $respuesta = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            
            error_log("=== RESPUESTA DE SUNAT ===");
            error_log("HTTP Code: $httpCode");
            error_log("Respuesta: " . substr($respuesta, 0, 500));
            
            if ($httpCode == 200) {
                $resultado = json_decode($respuesta, true);
                
                // ✅ GUARDAR CON LA SERIE CORRECTA
                $stmtGuardar = $conn->prepare("
                    INSERT INTO comprobantes_electronicos 
                    (pago_id, tipo_comprobante, serie_comprobante, numero_comprobante, 
                    fecha_emision, cliente_dni, monto_total, hash_cpe, xml_path, 
                    cdr_path, pdf_path, estado_sunat, codigo_respuesta, descripcion_respuesta) 
                    VALUES (?, '07', ?, ?, ?, ?, ?, ?, ?, ?, ?, 'PROCESADO', ?, ?)
                ");
                
                $pagoId = $comprobanteOriginal['pago_id'];
                $numeroNC = obtenerSiguienteNumero($conn, $serieNotaCredito, '07');
                $fechaEmision = date('Y-m-d');
                $hashCpe = $resultado['hash'] ?? '';
                $xmlPath = $resultado['ruta_xml'] ?? '';
                $cdrPath = $resultado['ruta_cdr'] ?? '';
                $pdfPath = $resultado['ruta_pdf'] ?? '';
                $codigoResp = $resultado['sunat_respuesta_codigo'] ?? 'N/A';
                $descripResp = $resultado['sunat_respuesta_descripcion'] ?? 'Sin respuesta';
                
                $stmtGuardar->bind_param("isssdsssssss", 
                    $pagoId, $serieNotaCredito, $numeroNC, $fechaEmision, 
                    $datosCliente['dni'], $montoNota, 
                    $hashCpe, $xmlPath, $cdrPath, $pdfPath,
                    $codigoResp, $descripResp
                );
                
                if ($stmtGuardar->execute()) {
                    $mensaje = "✅ Nota de Crédito $serieNotaCredito-$numeroNC emitida correctamente";
                    error_log("✅ Nota de Crédito generada: $serieNotaCredito-$numeroNC");
                } else {
                    $error = "Error al guardar la nota de crédito: " . $stmtGuardar->error;
                }
                
                $stmtGuardar->close();
            } else {
                $error = "Error al enviar a SUNAT. Código HTTP: $httpCode";
                error_log("❌ Error HTTP: $httpCode - Respuesta: $respuesta");
            }
        }
    }
    // ==================================================================================
    // PROCESAR EMISIÓN DE NOTA DE DÉBITO
    // ==================================================================================
    if (isset($_POST['emitir_nota_debito'])) {
        $comprobanteId = intval($_POST['comprobante_id_nd']);
        $motivoCodigo = $_POST['motivo_nd'];
        $montoNota = floatval($_POST['monto_nd']);
        $descripcionMotivo = mysqli_real_escape_string($conn, $_POST['descripcion_nd']);
        
        // Obtener datos del comprobante original
        $stmtOriginal = $conn->prepare("
            SELECT ce.*, p.cliente_dni, p.cliente_lote_id
            FROM comprobantes_electronicos ce
            INNER JOIN pagos p ON ce.pago_id = p.id
            WHERE ce.id = ?
        ");
        $stmtOriginal->bind_param("i", $comprobanteId);
        $stmtOriginal->execute();
        $comprobanteOriginal = $stmtOriginal->get_result()->fetch_assoc();
        $stmtOriginal->close();
        
        if (!$comprobanteOriginal) {
            $error = "No se encontró el comprobante original";
        } else {
            // Obtener datos del cliente
            $stmtCliente = $conn->prepare("SELECT * FROM clientes WHERE id = ?");
            $stmtCliente->bind_param("i", $comprobanteOriginal['cliente_lote_id']);
            $stmtCliente->execute();
            $datosCliente = $stmtCliente->get_result()->fetch_assoc();
            $stmtCliente->close();
            
            // Calcular totales para la nota de débito
            $totalGravadas = round($montoNota / 1.18, 2);
            $igvMonto = round($montoNota - $totalGravadas, 2);
            
            // ✅ DETERMINAR LA SERIE SEGÚN EL TIPO DE COMPROBANTE ORIGINAL
            $serieNotaDebito = '';
            if ($comprobanteOriginal['tipo_comprobante'] == '01') {
                // Factura → Nota de Débito con serie FD01
                $serieNotaDebito = 'FD01';
            } else if ($comprobanteOriginal['tipo_comprobante'] == '03') {
                // Boleta → Nota de Débito con serie BD01
                $serieNotaDebito = 'BD01';
            } else {
                // Por seguridad, usar FD01 por defecto (aunque no debería llegar aquí)
                $serieNotaDebito = 'FD01';
            }
            
            $dataNota = array(
                "total_gravadas" => number_format($totalGravadas, 2, '.', ''),
                "porcentaje_igv" => "18.00",
                "total_igv" => number_format($igvMonto, 2, '.', ''),
                "total" => number_format($montoNota, 2, '.', ''),
                "serie_comprobante" => $serieNotaDebito,  // ✅ AHORA SÍ CORRECTO
                "numero_comprobante" => obtenerSiguienteNumero($conn, $serieNotaDebito, '08'),
                "fecha_comprobante" => date('Y-m-d'),
                "cod_tipo_documento" => "08",
                "cod_moneda" => "PEN",
                
                "tipo_comprobante_modifica" => $comprobanteOriginal['tipo_comprobante'],
                "nro_documento_modifica" => $comprobanteOriginal['serie_comprobante'] . '-' . $comprobanteOriginal['numero_comprobante'],
                "cod_tipo_motivo" => $motivoCodigo,
                "descripcion_motivo" => $descripcionMotivo,
                
                "cliente_numerodocumento" => $datosCliente['dni'],
                "cliente_nombre" => $datosCliente['nombres'] . ' ' . $datosCliente['apellidos'],
                "cliente_tipodocumento" => "1",
                
                "emisor" => array(
                    "ruc" => EMISOR_RUC,
                    "tipo_doc" => "6",
                    "nom_comercial" => EMISOR_NOMBRE_COMERCIAL,
                    "razon_social" => EMISOR_RAZON_SOCIAL,
                    "codigo_ubigeo" => EMISOR_UBIGEO,
                    "direccion" => EMISOR_DIRECCION,
                    "direccion_departamento" => EMISOR_DEPARTAMENTO,
                    "direccion_provincia" => EMISOR_PROVINCIA,
                    "direccion_distrito" => EMISOR_DISTRITO,
                    "direccion_codigopais" => "PE",
                    "usuariosol" => EMISOR_USUARIO_SOL,
                    "clavesol" => EMISOR_CLAVE_SOL
                ),
                
                "detalle" => array(
                    array(
                        "txtITEM" => 1,
                        "txtUNIDAD_MEDIDA_DET" => "NIU",
                        "txtCANTIDAD_DET" => "1",
                        "txtPRECIO_DET" => number_format($montoNota, 2, '.', ''),
                        "txtSUB_TOTAL_DET" => number_format($totalGravadas, 2, '.', ''),
                        "txtPRECIO_TIPO_CODIGO" => "01",
                        "txtIGV" => number_format($igvMonto, 2, '.', ''),
                        "txtISC" => "0",
                        "txtIMPORTE_DET" => number_format($totalGravadas, 2, '.', ''),
                        "txtCOD_TIPO_OPERACION" => "10",
                        "txtCODIGO_DET" => "ND001",
                        "txtDESCRIPCION_DET" => $descripcionMotivo,
                        "txtPRECIO_SIN_IGV_DET" => number_format($totalGravadas, 2, '.', '')
                    )
                )
            );
            
            // Enviar a SUNAT
            $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? "https" : "http";
            $domain = $_SERVER['HTTP_HOST'];
            $urlAPI = $protocol . "://" . $domain . "/controllers/procesar_data.php";
            
            $dataNota['emisor_tipoproceso'] = '1';
            $postData = http_build_query($dataNota);
            
            $ch = curl_init($urlAPI);
            curl_setopt($ch, CURLOPT_POST, 1);
            curl_setopt($ch, CURLOPT_POSTFIELDS, $postData);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_TIMEOUT, 60);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            
            $respuesta = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            
            if ($httpCode == 200) {
                $resultado = json_decode($respuesta, true);
                
                // ✅ GUARDAR CON LA SERIE CORRECTA
                $stmtGuardar = $conn->prepare("
                    INSERT INTO comprobantes_electronicos 
                    (pago_id, tipo_comprobante, serie_comprobante, numero_comprobante, 
                    fecha_emision, cliente_dni, monto_total, hash_cpe, xml_path, 
                    cdr_path, pdf_path, estado_sunat, codigo_respuesta, descripcion_respuesta) 
                    VALUES (?, '08', ?, ?, ?, ?, ?, ?, ?, ?, ?, 'PROCESADO', ?, ?)
                ");
                
                $pagoId = $comprobanteOriginal['pago_id'];
                $numeroND = obtenerSiguienteNumero($conn, $serieNotaDebito, '08');
                $fechaEmision = date('Y-m-d');
                $hashCpe = $resultado['hash'] ?? '';
                $xmlPath = $resultado['ruta_xml'] ?? '';
                $cdrPath = $resultado['ruta_cdr'] ?? '';
                $pdfPath = $resultado['ruta_pdf'] ?? '';
                $codigoResp = $resultado['sunat_respuesta_codigo'] ?? 'N/A';
                $descripResp = $resultado['sunat_respuesta_descripcion'] ?? 'Sin respuesta';
                
                $stmtGuardar->bind_param("isssdsssssss", 
                    $pagoId, $serieNotaDebito, $numeroND, $fechaEmision, 
                    $datosCliente['dni'], $montoNota, 
                    $hashCpe, $xmlPath, $cdrPath, $pdfPath,
                    $codigoResp, $descripResp
                );
                
                if ($stmtGuardar->execute()) {
                    $mensaje = "✅ Nota de Débito $serieNotaDebito-$numeroND emitida correctamente";
                    error_log("✅ Nota de Débito generada: $serieNotaDebito-$numeroND");
                } else {
                    $error = "Error al guardar la nota de débito: " . $stmtGuardar->error;
                }
                
                $stmtGuardar->close();
            } else {
                $error = "Error al enviar a SUNAT. Código HTTP: $httpCode";
            }
        }
    }
    // ==================================================================================
    // PROCESAR ELIMINACIÓN DE PAGO
    // ==================================================================================
    if (isset($_POST['eliminar_pago']) && isset($_POST['pago_id_eliminar'])) {
        $pagoIdEliminar = intval($_POST['pago_id_eliminar']);
        
        if ($pagoIdEliminar > 0) {
            // Iniciar transacción
            $conn->begin_transaction();
            
            try {
                // 1️⃣ Obtener datos del pago antes de eliminar
                $stmtObtenerPago = $conn->prepare("
                    SELECT p.monto, p.cliente_lote_id, c.precio_lote, c.total_pagado
                    FROM pagos p
                    INNER JOIN clientes c ON p.cliente_lote_id = c.id
                    WHERE p.id = ?
                ");
                $stmtObtenerPago->bind_param("i", $pagoIdEliminar);
                $stmtObtenerPago->execute();
                $resultPago = $stmtObtenerPago->get_result();
                
                if ($resultPago->num_rows === 0) {
                    throw new Exception("Pago no encontrado");
                }
                
                $infoPago = $resultPago->fetch_assoc();
                $stmtObtenerPago->close();
                
                // 2️⃣ Eliminar comprobante electrónico si existe
                $stmtEliminarComprobante = $conn->prepare("DELETE FROM comprobantes_electronicos WHERE pago_id = ?");
                $stmtEliminarComprobante->bind_param("i", $pagoIdEliminar);
                $stmtEliminarComprobante->execute();
                $stmtEliminarComprobante->close();
                
                // 3️⃣ Eliminar ingreso relacionado si existe
                $stmtEliminarIngreso = $conn->prepare("DELETE FROM ingresos WHERE pago_id = ?");
                $stmtEliminarIngreso->bind_param("i", $pagoIdEliminar);
                $stmtEliminarIngreso->execute();
                $stmtEliminarIngreso->close();
                
                // 4️⃣ Eliminar el pago
                $stmtEliminarPago = $conn->prepare("DELETE FROM pagos WHERE id = ?");
                $stmtEliminarPago->bind_param("i", $pagoIdEliminar);
                $stmtEliminarPago->execute();
                $stmtEliminarPago->close();
                
                // 5️⃣ Actualizar totales del cliente
                $nuevoTotalPagado = $infoPago['total_pagado'] - $infoPago['monto'];
                $nuevoPrecioRestante = $infoPago['precio_lote'] - $nuevoTotalPagado;
                
                $stmtActualizarCliente = $conn->prepare("
                    UPDATE clientes 
                    SET total_pagado = ?, 
                        precio_restante = ? 
                    WHERE id = ?
                ");
                $stmtActualizarCliente->bind_param("ddi", $nuevoTotalPagado, $nuevoPrecioRestante, $infoPago['cliente_lote_id']);
                $stmtActualizarCliente->execute();
                $stmtActualizarCliente->close();
                
                // 6️⃣ Confirmar transacción
                $conn->commit();
                
                $mensaje = "✅ Pago eliminado correctamente. Monto devuelto: S/. " . number_format($infoPago['monto'], 2, '.', ',');
                error_log("✅ Pago ID $pagoIdEliminar eliminado exitosamente");
                
                // Redirigir para evitar reenvío del formulario
                header("Location: victorcobranza.php?tab=registro&success=delete");
                exit;
                
            } catch (Exception $e) {
                // Revertir en caso de error
                $conn->rollback();
                $error = "❌ Error al eliminar el pago: " . $e->getMessage();
                error_log("❌ Error eliminando pago ID $pagoIdEliminar: " . $e->getMessage());
            }
        } else {
            $error = "❌ ID de pago inválido";
        }
    }
    // ==================================================================================
    // SUBIR COMPROBANTE MANUAL PARA UN PAGO
    // ==================================================================================
    if (isset($_POST['subir_comprobante_pago']) && isset($_FILES['archivo_comp']) && is_array($_FILES['archivo_comp']['name'])) {
        $pagoIdComp  = intval($_POST['pago_id_comp']);
        $allowedMime = ['image/jpeg','image/png','image/webp','application/pdf'];
        $allowedExt  = ['jpg','jpeg','png','webp','pdf'];
        if ($pagoIdComp > 0) {
            $uploadDir = __DIR__ . '/uploads/comprobantes_manuales/';
            if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);
            $stmtUp = $conn->prepare("INSERT INTO pago_archivos (pago_id, nombre_archivo) VALUES (?, ?)");
            $subioCorrecto = false;
            if ($stmtUp) {
                foreach ($_FILES['archivo_comp']['name'] as $i => $origName) {
                    if ($_FILES['archivo_comp']['error'][$i] !== UPLOAD_ERR_OK) continue;
                    $mime = mime_content_type($_FILES['archivo_comp']['tmp_name'][$i]);
                    $ext  = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
                    if (!in_array($mime, $allowedMime) || !in_array($ext, $allowedExt) || $_FILES['archivo_comp']['size'][$i] > 10 * 1024 * 1024) continue;
                    $filename = 'pago_' . $pagoIdComp . '_' . time() . '_' . $i . '.' . $ext;
                    if (move_uploaded_file($_FILES['archivo_comp']['tmp_name'][$i], $uploadDir . $filename)) {
                        $stmtUp->bind_param("is", $pagoIdComp, $filename);
                        $stmtUp->execute();
                        $subioCorrecto = true;
                    }
                }
                $stmtUp->close();
            }
            if ($subioCorrecto) {
                $stmtGetLote = $conn->prepare("SELECT cliente_lote_id FROM pagos WHERE id = ?");
                $stmtGetLote->bind_param("i", $pagoIdComp);
                $stmtGetLote->execute();
                $resLote = $stmtGetLote->get_result()->fetch_assoc();
                $stmtGetLote->close();
                if ($resLote && !empty($resLote['cliente_lote_id'])) {
                    $clienteIdRedir = intval($resLote['cliente_lote_id']);
                    if (!empty($_SERVER['HTTP_X_REQUESTED_WITH'])) {
                        header('Content-Type: application/json');
                        echo json_encode(['success' => true, 'cliente_id' => $clienteIdRedir]);
                        exit;
                    }
                    $_SESSION['pago_registrado_msg'] = "✅ Comprobante(s) subido(s) correctamente.";
                    header("Location: ameliacobranza.php?tab=registro&cliente_id=" . $clienteIdRedir);
                    exit;
                }
                $mensaje = "✅ Comprobante(s) subido(s) correctamente.";
            } else {
                $error = "❌ Ningún archivo válido. Solo JPG, PNG, WEBP o PDF (máx 10MB).";
            }
        } else {
            $error = "❌ ID de pago inválido.";
        }
    }

    // ==================================================================================
    // OBTENER ÚLTIMO PAGO DEL CLIENTE (por AJAX)
    // ==================================================================================
    if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['obtener_ultimo_pago'])) {
        header('Content-Type: application/json');
        
        $cliente_id = intval($_GET['id']);
        
        $stmt = $conn->prepare("
            SELECT id, fecha_pago, monto, estado, notas 
            FROM pagos 
            WHERE cliente_lote_id = ? 
            ORDER BY id DESC 
            LIMIT 1
        ");
        
        $stmt->bind_param("i", $cliente_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $pago = $result->fetch_assoc();
            echo json_encode(['success' => true, 'pago' => $pago]);
        } else {
            echo json_encode(['success' => false, 'error' => 'No se encontró ningún pago']);
        }
        
        $stmt->close();
        exit;
    }
    if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['obtener_cliente'])) {
        header('Content-Type: application/json');
        
        $cliente_id = intval($_GET['id']);
        
        $stmt = $conn->prepare("
            SELECT id, nombres, apellidos, dni, manzana, lote, precio_lote, 
                cuota_mensual, asesor, estado, direccion, fecha_registro, total_pagado
            FROM clientes 
            WHERE id = ?
        ");
        
        $stmt->bind_param("i", $cliente_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $cliente = $result->fetch_assoc();
            echo json_encode(['success' => true, 'cliente' => $cliente]);
        } else {
            echo json_encode(['success' => false, 'error' => 'Cliente no encontrado']);
        }
        
        $stmt->close();
        exit;
    }


    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['dashboard_action'])) {
        header('Content-Type: application/json');
        
        $action = $_POST['dashboard_action'];
        
        switch ($action) {
            case 'obtener_resumen_pagos':
                $stmt = $conn->prepare("
                    SELECT 
                        COUNT(CASE WHEN c.estado = 'pagado' THEN 1 END) as completamente_pagados,
                        COUNT(CASE WHEN c.estado = 'financiamiento' THEN 1 END) as en_financiamiento,
                        COUNT(CASE WHEN c.estado = 'reservado' THEN 1 END) as reservados,
                        SUM(CASE WHEN c.total_pagado > 0 THEN c.total_pagado ELSE 0 END) as total_recaudado,
                        SUM(c.precio_lote) as total_esperado
                    FROM clientes c
                ");
                
                $stmt->execute();
                $resultado = $stmt->get_result()->fetch_assoc();
                $stmt->close();
                
                echo json_encode([
                    'success' => true,
                    'resumen' => $resultado,
                    'timestamp' => date('Y-m-d H:i:s')
                ]);
                break;
                
            case 'verificar_sincronizacion':
                $stmt = $conn->prepare("
                    SELECT 
                        l.manzana, l.lote, l.estado as estado_lote,
                        c.estado as estado_cliente, c.total_pagado, c.precio_lote
                    FROM lotes l
                    LEFT JOIN clientes c ON l.manzana = c.manzana AND l.lote = c.lote
                    WHERE 
                        (l.estado = 'Libre' AND c.id IS NOT NULL) OR
                        (l.estado = 'Vendido' AND c.total_pagado < c.precio_lote) OR
                        (l.estado != 'Vendido' AND c.total_pagado >= c.precio_lote)
                ");
                
                $stmt->execute();
                $desincronizados = [];
                $result = $stmt->get_result();
                
                while ($row = $result->fetch_assoc()) {
                    $desincronizados[] = $row;
                }
                
                $stmt->close();
                
                echo json_encode([
                    'success' => true,
                    'desincronizados' => $desincronizados,
                    'total_desincronizados' => count($desincronizados)
                ]);
                break;
                
            default:
                echo json_encode(['success' => false, 'error' => 'Acción no reconocida']);
                break;
        }
        
        exit;
    }

    function registrarLogCambioEstado($clienteId, $estadoAnterior, $estadoNuevo, $monto, $conn) {
        try {
            $checkTable = $conn->query("SHOW TABLES LIKE 'logs_cambios_estado'");
            if ($checkTable->num_rows == 0) {
                $createLog = "CREATE TABLE logs_cambios_estado (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    cliente_id INT NOT NULL,
                    estado_anterior VARCHAR(50),
                    estado_nuevo VARCHAR(50),
                    monto_pago DECIMAL(10,2),
                    fecha_cambio TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    usuario VARCHAR(100) DEFAULT 'Sistema',
                    INDEX (cliente_id),
                    INDEX (fecha_cambio)
                )";
                $conn->query($createLog);
            }
            
            $stmt = $conn->prepare("
                INSERT INTO logs_cambios_estado 
                (cliente_id, estado_anterior, estado_nuevo, monto_pago) 
                VALUES (?, ?, ?, ?)
            ");
            $stmt->bind_param("issd", $clienteId, $estadoAnterior, $estadoNuevo, $monto);
            $stmt->execute();
            $stmt->close();
            
            return true;
        } catch (Exception $e) {
            error_log("Error registrando log de cambio: " . $e->getMessage());
            return false;
        }
    }


    // PRG: Redirigir después de pago exitoso para evitar duplicado al recargar
    if ($pagoRegistrado && !empty($mensaje)) {
        $_SESSION['pago_registrado_msg'] = $mensaje;
        $redirect_url = $_SERVER['PHP_SELF'] . '?tab=' . urlencode($activeTab);
        if (!empty($_GET['cliente_id'])) {
            $redirect_url .= '&cliente_id=' . intval($_GET['cliente_id']);
        } elseif (isset($cliente_lote_id) && $cliente_lote_id > 0) {
            $redirect_url .= '&cliente_id=' . intval($cliente_lote_id);
        }
        header("Location: " . $redirect_url);
        exit();
    }

    if ($pagoRegistrado) {
        $todosLosClientes = [];
        $stmtTodosClientes = $conn->prepare("SELECT * FROM clientes ORDER BY apellidos ASC, dni ASC, id ASC");
        
        if ($stmtTodosClientes === false) {
            $error = "Error al preparar la consulta: " . $conn->error;
        } else {
            $stmtTodosClientes->execute();
            $result = $stmtTodosClientes->get_result();
            
            $todosLosClientes = [];
            
            while ($cliente = $result->fetch_assoc()) {
                $todosLosClientes[$cliente['id']] = $cliente;
            }
            
            $todosLosClientes = array_values($todosLosClientes);
            
            $stmtTodosClientes->close();
        }
        
        if (isset($cliente_lote_id) && $cliente_lote_id > 0) {
            $stmt = $conn->prepare("SELECT * FROM clientes WHERE id = ? LIMIT 1");
            $stmt->bind_param("i", $cliente_lote_id);
            $stmt->execute();
            $resultado = $stmt->get_result();
            
            if ($resultado->num_rows > 0) {
                $clienteEncontrado = $resultado->fetch_assoc();
                $mostrarFormulario = true;
            }
            
            $stmt->close();
        }
        else if (isset($cliente_dni)) {
            $stmt = $conn->prepare("SELECT * FROM clientes WHERE dni = ? LIMIT 1");
            $stmt->bind_param("s", $cliente_dni);
            $stmt->execute();
            $resultado = $stmt->get_result();
            
            if ($resultado->num_rows > 0) {
                $clienteEncontrado = $resultado->fetch_assoc();
                $mostrarFormulario = true;
            }
            
            $stmt->close();
        }
    }

    // Cargar cliente desde GET ?cliente_id= (después de redirect PRG)
    if (empty($clienteEncontrado) && !empty($_GET['cliente_id'])) {
        $getClienteId = intval($_GET['cliente_id']);
        $stmtGetCliente = $conn->prepare("SELECT * FROM clientes WHERE id = ? LIMIT 1");
        if ($stmtGetCliente) {
            $stmtGetCliente->bind_param("i", $getClienteId);
            $stmtGetCliente->execute();
            $resGetCliente = $stmtGetCliente->get_result();
            if ($resGetCliente->num_rows > 0) {
                $clienteEncontrado = $resGetCliente->fetch_assoc();
                $mostrarFormulario = true;
            }
            $stmtGetCliente->close();
        }
    }

    $historialPagos = [];
    if ($mostrarFormulario && $clienteEncontrado) {
        $stmtHistorial = $conn->prepare("
            SELECT id, cliente_dni, cliente_lote_id, fecha_pago, fecha_inicio,
                fecha_final, monto, estado, notas, fecha_registro, es_pago_inicial, es_reserva,
                archivo_comprobante
            FROM pagos
            WHERE cliente_lote_id = ?
            ORDER BY id DESC
        ");
        
        if ($stmtHistorial) {
            $stmtHistorial->bind_param("i", $clienteEncontrado['id']);
            $stmtHistorial->execute();
            $resultadoHistorial = $stmtHistorial->get_result();
            
            $historialPagos = [];
            
            while ($pago = $resultadoHistorial->fetch_assoc()) {
                $historialPagos[] = $pago;
            }
            
            $stmtHistorial->close();
        }
    }

    // Cargar archivos de pago_archivos para el historial (1:N)
    $archivosXPago = [];
    if (!empty($historialPagos)) {
        $idsHistorial = implode(',', array_map('intval', array_column($historialPagos, 'id')));
        $resArchivos = $conn->query("SELECT pago_id, nombre_archivo FROM pago_archivos WHERE pago_id IN ($idsHistorial) ORDER BY id ASC");
        if ($resArchivos) {
            while ($rowArch = $resArchivos->fetch_assoc()) {
                $archivosXPago[$rowArch['pago_id']][] = $rowArch['nombre_archivo'];
            }
        }
    }

    $ultimasCuotasPorCliente = [];

    if (count($todosLosClientes) > 0 && $tablePagos->num_rows > 0) {
        foreach ($todosLosClientes as &$cliente) {
            $checkCuotaMensualColumn = $conn->query("SHOW COLUMNS FROM clientes LIKE 'cuota_mensual'");
            if ($checkCuotaMensualColumn->num_rows == 0) {
                $conn->query("ALTER TABLE clientes ADD COLUMN cuota_mensual DECIMAL(10,2) DEFAULT 0");
            }
            
            $cliente['ultimo_estado'] = determinarEstadoCliente($cliente, $conn);
            
            $stmtUltimoPago = $conn->prepare("
                SELECT fecha_pago, fecha_final, notas, monto, es_pago_inicial, es_reserva, estado
                FROM pagos 
                WHERE cliente_lote_id = ? 
                ORDER BY fecha_pago DESC, id DESC LIMIT 1
            ");
            
            $stmtUltimoPago->bind_param("i", $cliente['id']);
            $stmtUltimoPago->execute();
            $resultUltimoPago = $stmtUltimoPago->get_result();
            
            if ($resultUltimoPago->num_rows > 0) {
                $ultimoPago = $resultUltimoPago->fetch_assoc();
                
                $cliente['ultima_fecha_pago'] = $ultimoPago['fecha_pago'];
                $cliente['fecha_final'] = $ultimoPago['fecha_final'];
                $cliente['notas'] = $ultimoPago['notas'];
                
                $fechaFinal = new DateTime($ultimoPago['fecha_final']);
                $hoy = new DateTime();
                $cliente['vencido'] = ($cliente['ultimo_estado'] != 'pagado' && $fechaFinal < $hoy);
                
            } else {
                $estadoBase = strtolower(trim($cliente['estado']));
                
                if ($estadoBase == 'pagado' || $estadoBase == 'contado') {
                    $cliente['ultimo_estado'] = 'pagado';
                    $cliente['ultima_fecha_pago'] = $cliente['fecha_registro'] ?? date('Y-m-d');
                    $cliente['fecha_final'] = date('Y-m-d', strtotime($cliente['fecha_registro'] . ' +1 year'));
                    $cliente['notas'] = 'Pago al contado registrado en el sistema';
                    $cliente['vencido'] = false;
                    
                    if (!isset($cliente['cuota_mensual']) || $cliente['cuota_mensual'] == 0) {
                        $cliente['cuota_mensual'] = $cliente['precio_lote'];
                        
                        $updateCuotaContado = $conn->prepare("UPDATE clientes SET cuota_mensual = ? WHERE id = ?");
                        $updateCuotaContado->bind_param("di", $cliente['precio_lote'], $cliente['id']);
                        $updateCuotaContado->execute();
                        $updateCuotaContado->close();
                    }
                } else {
                    $cliente['ultimo_estado'] = $estadoBase;
                    $cliente['ultima_fecha_pago'] = '-';
                    $cliente['vencido'] = false;
                    $cliente['notas'] = 'Sin pagos registrados';
                    
                    if (!isset($cliente['cuota_mensual'])) {
                        $cliente['cuota_mensual'] = 0;
                    }
                }
            }
            
            $stmtUltimoPago->close();
        }
    }

    $pagosVencidos = [];
    $pagosPendientes = [];

    if ($tablePagos->num_rows > 0) {
        $checkLoteIdColumn = $conn->query("SHOW COLUMNS FROM pagos LIKE 'cliente_lote_id'");
        if ($checkLoteIdColumn->num_rows == 0) {
            $conn->query("ALTER TABLE pagos ADD COLUMN cliente_lote_id INT DEFAULT NULL");
            $conn->query("ALTER TABLE pagos ADD INDEX (cliente_lote_id)");
            $mensaje .= "Se ha añadido campo para identificar el lote específico en los pagos. ";
        }
    }

    function registrarPagoSinDuplicar($conn, $cliente_dni, $cliente_lote_id, $fecha_pago, $fecha_inicio, $fecha_final, $monto, $estado, $notas, $es_pago_inicial, $es_reserva) {
        $checkDuplicado = $conn->prepare("
            SELECT id FROM pagos 
            WHERE cliente_dni = ? 
            AND cliente_lote_id = ? 
            AND fecha_pago = ? 
            AND monto = ? 
            AND estado = ?
            AND fecha_registro >= NOW() - INTERVAL 1 DAY
        ");
        
        $checkDuplicado->bind_param("sisds", $cliente_dni, $cliente_lote_id, $fecha_pago, $monto, $estado);
        $checkDuplicado->execute();
        $resultDuplicado = $checkDuplicado->get_result();
        
        if ($resultDuplicado->num_rows > 0) {
            $checkDuplicado->close();
            return ["success" => false, "error" => "Ya se registró un pago idéntico recientemente."];
        }
        
        $checkDuplicado->close();
        
        $stmtPago = $conn->prepare("
            INSERT INTO pagos 
            (cliente_dni, cliente_lote_id, fecha_pago, fecha_inicio, fecha_final, monto, estado, notas, es_pago_inicial, es_reserva) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");

        if ($stmtPago === false) {
            return ["success" => false, "error" => "Error al preparar la consulta de inserción: " . $conn->error];
        }
        
        $stmtPago->bind_param("sisssdssii", $cliente_dni, $cliente_lote_id, $fecha_pago, $fecha_inicio, $fecha_final, $monto, $estado, $notas, $es_pago_inicial, $es_reserva);
        
        if ($stmtPago->execute()) {
            $stmtPago->close();
            return ["success" => true, "mensaje" => "Pago registrado con éxito", "pago_id" => $conn->insert_id];
        } else {
            $error = $stmtPago->error;
            $stmtPago->close();
            return ["success" => false, "error" => "Error al registrar el pago: " . $error];
        }
    }

    function corregirCuotasMensualesExistentes($conn) {
        echo "<h3>🔧 Corrigiendo cuotas mensuales existentes...</h3>";
        
        $sqlContado = "UPDATE clientes 
                    SET cuota_mensual = precio_lote 
                    WHERE estado = 'contado' 
                    AND cuota_mensual = 0";
        
        if ($conn->query($sqlContado)) {
            $afectados = $conn->affected_rows;
            echo "✅ Corregidos $afectados clientes con pago al contado<br>";
        }
        
        $sqlFinanciamiento = "UPDATE clientes 
                            SET cuota_mensual = ROUND(precio_lote / numero_cuotas, 2)
                            WHERE estado IN ('financiamiento', 'financiado') 
                            AND cuota_mensual = 0 
                            AND numero_cuotas > 0";
        
        if ($conn->query($sqlFinanciamiento)) {
            $afectados = $conn->affected_rows;
            echo "✅ Corregidos $afectados clientes con financiamiento<br>";
        }
        
        $verificacion = "SELECT id, nombres, apellidos, estado, precio_lote, cuota_mensual, numero_cuotas
                        FROM clientes 
                        WHERE cuota_mensual = 0 AND estado != 'reservado'";
        
        $result = $conn->query($verificacion);
        
        if ($result->num_rows > 0) {
            echo "<h4>⚠️ Clientes que aún tienen problemas:</h4>";
            while ($row = $result->fetch_assoc()) {
                echo "ID: {$row['id']} - {$row['nombres']} {$row['apellidos']} - Estado: {$row['estado']} - Cuotas: {$row['numero_cuotas']}<br>";
            }
        } else {
            echo "✅ Todos los clientes tienen cuotas correctas<br>";
        }
    }

    ?>
    <!DOCTYPE html>
    <html lang="es">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Sistema de Cobranza</title>
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.0/font/bootstrap-icons.css">
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css">
        <style>
        /* Estilos base y reset */
        :root {
                --primary: #E91E8C;
                --primary-light: #F5B3D9;
                --primary-dark: #D91E6C;
                --success: #4cc9f0;
                --success-dark: #0077b6;
                --warning: #ff9e00;
                --danger: #e63946;
                --light: #f8f9fa;
                --dark: #212529;
                --gray: #6c757d;
                --border-radius: 12px;
                --box-shadow: 0 8px 30px rgba(0, 0, 0, 0.12);
                --transition: all 0.3s ease;
                --font-main: 'Poppins', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, sans-serif;
                --color-primario: #E91E8C;
        --color-secundario: #8B4789;
        --color-acento: #D91E6C;
        --color-hover: rgba(233, 30, 140, 0.08);
        --color-texto: #334155;
        --color-texto-claro: #64748b;
        --color-fondo: #ffffff;
        --color-borde: #e2e8f0;
        --sombra-suave: 0 4px 20px rgba(15, 23, 42, 0.08);
        --sombra-media: 0 8px 30px rgba(15, 23, 42, 0.12);
        --transicion: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        --radio: 12px;
            }

            /* Base Styles */
            body {
                background: linear-gradient(135deg, #f5f7fa 0%, #e4e8f0 100%);
                font-family: var(--font-main);
                color: #333;
                line-height: 1.6;
                padding-top: 40px;
                padding-bottom: 40px;
            }

            .container {
                background-color: #fff;
                border-radius: var(--border-radius);
                box-shadow: var(--box-shadow);
                padding: 30px;
                margin-top:70px;
                margin-bottom: 40px;
                max-width: 1700px;
                position: relative;
                overflow: hidden;
            }

            .container::before {
                content: "";
                position: absolute;
                top: 0;
                left: 0;
                width: 100%;
                height: 10px;
                background: linear-gradient(90deg, var(--primary), var(--success));
            }

            /* Typography */
            h1, h2, h3, h4, h5, h6 {
                color: var(--dark);
                font-weight: 600;
                margin-bottom: 1rem;
            }

            h1 {
                font-size: 2.4rem;
                text-align: center;
                margin-bottom: 2rem;
                position: relative;
                padding-bottom: 15px;
                color: var(--primary-dark);
            }

            h1::after {
                content: "";
                position: absolute;
                bottom: 0;
                left: 50%;
                transform: translateX(-50%);
                height: 5px;
                width: 100px;
                background: linear-gradient(90deg, var(--primary), var(--success));
                border-radius: 5px;
            }

            h2 {
                font-size: 1.8rem;
                color: var(--primary);
            }

            h3 {
                font-size: 1.5rem;
                margin-bottom: 1.2rem;
            }

            h4 {
                font-size: 1.3rem;
                color: var(--primary);
                margin-top: 20px;
                margin-bottom: 20px;
                position: relative;
                display: inline-block;
            }

            h4::after {
                content: "";
                position: absolute;
                bottom: -8px;
                left: 0;
                height: 3px;
                width: 70%;
                background: linear-gradient(90deg, var(--primary-light), transparent);
                border-radius: 2px;
            }

            /* Cards */
            .card {
                border: none;
                border-radius: var(--border-radius);
                box-shadow: 0 10px 30px rgba(0, 0, 0, 0.08);
                margin-bottom: 30px;
                transition: var(--transition);
                overflow: hidden;
                position: relative;
            }

            .card:hover {
                transform: translateY(-5px);
                box-shadow: 0 15px 35px rgba(0, 0, 0, 0.15);
            }

            .card-header {
                padding: 20px 25px;
                font-weight: 600;
                border: none;
                position: relative;
                overflow: hidden;
            }

            .card-header h3 {
                margin-bottom: 0;
                z-index: 1;
                position: relative;
            }

            .card-header::before {
                content: "";
                position: absolute;
                top: -10px;
                left: -10px;
                width: 120%;
                height: 300%;
                opacity: 0.1;
                transform: rotate(-5deg);
                background: #fff;
            }

            .card-header.bg-primary {
                background: linear-gradient(135deg, var(--primary), var(--primary-dark)) !important;
            }

            .card-header.bg-success {
                background: linear-gradient(135deg, var(--success), var(--success-dark)) !important;
            }

            .card-header.bg-info {
                background: linear-gradient(135deg, #0dcaf0, #0099cc) !important;
            }

            .card-header.bg-dark {
                background: linear-gradient(135deg, #343a40, #212529) !important;
            }

            .card-body {
                padding: 30px;
                position: relative;
                z-index: 1;
            }

            /* Client Info Box */
            .client-info {
                background-color: rgba(243, 246, 249, 0.7);
                border-radius: var(--border-radius);
                padding: 25px;
                margin-bottom: 30px;
                border-left: 5px solid var(--primary);
                position: relative;
                box-shadow: inset 0 2px 10px rgba(0, 0, 0, 0.05);
                transition: var(--transition);
            }

            .client-info:hover {
                box-shadow: inset 0 2px 15px rgba(0, 0, 0, 0.1);
            }

            .client-info::before {
                content: "👤";
                position: absolute;
                top: 10px;
                right: 20px;
                font-size: 2rem;
                opacity: 0.1;
            }

            .client-info p {
                margin-bottom: 12px;
                font-size: 1.05rem;
                display: flex;
                flex-wrap: wrap;
            }

            .client-info strong {
                color: var(--primary-dark);
                display: inline-block;
                width: 140px;
                font-weight: 600;
            }

            /* Form Elements */
            .form-control, .form-select {
                border-radius: 10px;
                padding: 12px 18px;
                border: 1px solid rgba(0, 0, 0, 0.1);
                transition: var(--transition);
                font-size: 1rem;
                box-shadow: 0 2px 5px rgba(0, 0, 0, 0.02);
            }

            .form-control:focus, .form-select:focus {
                border-color: var(--primary);
                box-shadow: 0 0 0 0.25rem rgba(67, 97, 238, 0.2);
            }

            .form-control::placeholder {
                color: #adb5bd;
            }

            .form-label {
                font-weight: 500;
                color: #495057;
                margin-bottom: 10px;
                font-size: 0.95rem;
            }

            .input-group .form-control:first-child {
                border-top-right-radius: 0;
                border-bottom-right-radius: 0;
            }

            .input-group-text {
                background-color: var(--primary);
                color: white;
                border: none;
                border-radius: 0 10px 10px 0;
            }

            /* Buttons */
            .btn {
                padding: 12px 25px;
                border-radius: 10px;
                font-weight: 500;
                transition: var(--transition);
                text-transform: uppercase;
                letter-spacing: 0.5px;
                font-size: 0.9rem;
                position: relative;
                overflow: hidden;
                box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
            }

            .btn::after {
                content: "";
                position: absolute;
                top: 50%;
                left: 50%;
                width: 5px;
                height: 5px;
                background: rgba(255, 255, 255, 0.5);
                opacity: 0;
                border-radius: 100%;
                transform: scale(1, 1) translate(-50%);
                transform-origin: 50% 50%;
            }

            .btn:focus:not(:active)::after {
                animation: ripple 1s ease-out;
            }

            @keyframes ripple {
                0% {
                    transform: scale(0, 0);
                    opacity: 0;
                }
                20% {
                    transform: scale(25, 25);
                    opacity: 0.5;
                }
                100% {
                    opacity: 0;
                    transform: scale(40, 40);
                }
            }

            .btn-primary {
                background: linear-gradient(135deg, var(--primary), var(--primary-dark));
                border: none;
            }

            .btn-primary:hover {
                background: linear-gradient(135deg, var(--primary-dark), #2b2d77);
                transform: translateY(-3px);
                box-shadow: 0 8px 20px rgba(67, 97, 238, 0.3);
            }

            .btn-success {
                background: linear-gradient(135deg, var(--success), var(--success-dark));
                border: none;
            }

            .btn-success:hover {
                background: linear-gradient(135deg, var(--success-dark), #005f8b);
                transform: translateY(-3px);
                box-shadow: 0 8px 20px rgba(0, 119, 182, 0.3);
            }

            .btn-secondary {
                background: linear-gradient(135deg, #6c757d, #495057);
                border: none;
            }

            .btn-secondary:hover {
                background: linear-gradient(135deg, #495057, #343a40);
                transform: translateY(-3px);
                box-shadow: 0 8px 20px rgba(73, 80, 87, 0.3);
            }

            .btn-sm {
                padding: 8px 16px;
                font-size: 0.85rem;
            }

            /* Tables */
            .table-responsive {
                border-radius: var(--border-radius);
                box-shadow: 0 5px 20px rgba(0, 0, 0, 0.08);
                overflow: hidden;
                margin-top: 20px;
            }

            .table {
                margin-bottom: 0;
                font-size: 0.95rem;
                border-collapse: separate;
                border-spacing: 0;
                width: 100%;
            }

            .table thead th {
                background: linear-gradient(135deg, #f8f9fa, #e9ecef);
                color: var(--dark);
                font-weight: 600;
                text-transform: uppercase;
                font-size: 0.8rem;
                letter-spacing: 0.5px;
                padding: 16px 15px;
                border-bottom: 2px solid rgba(0, 0, 0, 0.05);
                vertical-align: middle;
            }

            .table tbody tr {
                transition: var(--transition);
            }

            .table tbody tr:hover {
                background-color: rgba(67, 97, 238, 0.05);
            }

            .table td {
                padding: 15px;
                vertical-align: middle;
                border-bottom: 1px solid rgba(0, 0, 0, 0.05);
            }

            .table tbody tr:last-child td {
                border-bottom: none;
            }

            /* Badges */
            .badge {
                padding: 8px 12px;
                font-weight: 500;
                border-radius: 30px;
                font-size: 0.8rem;
                letter-spacing: 0.5px;
                box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
            }

            .badge.bg-success {
                background: linear-gradient(135deg, var(--success), var(--success-dark)) !important;
            }

            .badge.bg-warning {
                background: linear-gradient(135deg, var(--warning), #ff7b00) !important;
                color: #343a40;
            }

            .badge.bg-danger {
                background: linear-gradient(135deg, var(--danger), #c1121f) !important;
            }

            .badge.bg-info {
                background: linear-gradient(135deg, #0dcaf0, #0099cc) !important;
                color: #fff;
            }

            .badge.bg-secondary {
                background: linear-gradient(135deg, #6c757d, #495057) !important;
            }

            .badge.bg-sin-pagos {
                background: linear-gradient(135deg, #adb5bd, #6c757d) !important;
            }

            /* Nav Tabs */
            .nav-tabs {
                margin-bottom: 30px;
                border-bottom: 1px solid rgba(0, 0, 0, 0.1);
                padding: 0 10px;
            }

            .nav-tabs .nav-link {
                padding: 15px 25px;
                border: none;
                border-radius: var(--border-radius) var(--border-radius) 0 0;
                font-weight: 500;
                color: var(--gray);
                position: relative;
                transition: var(--transition);
                margin-right: 5px;
                letter-spacing: 0.5px;
                font-size: 0.95rem;
            }

            .nav-tabs .nav-link:hover {
                color: var(--primary);
                background-color: rgba(67, 97, 238, 0.05);
            }

            .nav-tabs .nav-link.active {
                color: var(--primary);
                background-color: #fff;
                border-top: 3px solid var(--primary);
                font-weight: 600;
                margin-bottom: -1px;
            }

            .nav-tabs .nav-link.active::after {
                content: "";
                position: absolute;
                bottom: 0;
                left: 0;
                width: 100%;
                height: 1px;
                background-color: #fff;
            }

            /* Alerts */
            .alert {
                border-radius: var(--border-radius);
                border: none;
                padding: 16px 20px;
                margin-top: 20px;
                margin-bottom: 30px;
                font-weight: 500;
                position: relative;
            }

            .alert::before {
                font-family: "bootstrap-icons";
                font-weight: 900;
                position: absolute;
                left: 20px;
                top: 50%;
                transform: translateY(-50%);
                font-size: 1.2rem;
            }

            .alert-success {
                background-color: rgba(25, 135, 84, 0.1);
                color: #0f5132;
                border-left: 5px solid #198754;
                padding-left: 50px;
            }

            .alert-success::before {
                content: "\F270";
                color: #198754;
            }

            .alert-danger {
                background-color: rgba(220, 53, 69, 0.1);
                color: #842029;
                border-left: 5px solid #dc3545;
                padding-left: 50px;
            }

            .alert-danger::before {
                content: "\F623";
                color: #dc3545;
            }

            .alert-info {
                background-color: rgba(13, 202, 240, 0.1);
                color: #055160;
                border-left: 5px solid #0dcaf0;
                padding-left: 50px;
            }

            .alert-info::before {
                content: "\F431";
                color: #0dcaf0;
            }

            .alert-warning {
                background-color: rgba(255, 193, 7, 0.1);
                color: #664d03;
                border-left: 5px solid #ffc107;
                padding-left: 50px;
            }

            .alert-warning::before {
                content: "\F334";
                color: #ffc107;
            }

            /* Button Group */
            .btn-group {
                display: flex;
                gap: 8px;
            }
            /* ✅ Estilos para botón eliminar */
    .btn-outline-danger {
        background-color: transparent;
        border: 1px solid #dc3545;
        color: #dc3545;
        transition: all 0.3s ease;
    }

    .btn-outline-danger:hover {
        background-color: #dc3545;
        color: white;
        transform: translateY(-2px);
        box-shadow: 0 4px 8px rgba(220, 53, 69, 0.3);
    }

    .btn-outline-danger i {
        transition: transform 0.3s ease;
    }

    .btn-outline-danger:hover i {
        transform: scale(1.2);
    }

            /* Custom animations */
            @keyframes fadeIn {
                from { opacity: 0; transform: translateY(20px); }
                to { opacity: 1; transform: translateY(0); }
            }

        @keyframes pulseButton {
            0% { box-shadow: 0 0 0 0 rgba(var(--primary-rgb), 0.4); }
            70% { box-shadow: 0 0 0 10px rgba(var(--primary-rgb), 0); }
            100% { box-shadow: 0 0 0 0 rgba(var(--primary-rgb), 0); }
        }

        .card {
            animation: fadeIn 0.5s ease-out forwards;
        }

        /* Add animation delay to create a staggered effect */
        .card:nth-child(1) { animation-delay: 0s; }
        .card:nth-child(2) { animation-delay: 0.1s; }
        .card:nth-child(3) { animation-delay: 0.2s; }

        /* Responsive adjustments */
        @media (max-width: 768px) {
            .container {
                padding: 20px 15px;
            }
            
            .card-body {
                padding: 20px 15px;
            }
            
            .client-info {
                padding: 15px;
            }
            
            .client-info strong {
                width: 100%;
                display: block;
                margin-bottom: 2px;
            }
            
            .btn {
                width: 100%;
                margin-bottom: 10px;
                padding: 10px 15px;
            }
            
            .btn-group {
                flex-direction: column;
            }
            
            .nav-tabs .nav-link {
                padding: 12px 15px;
                font-size: 0.9rem;
            }
            
            h1 {
                font-size: 1.8rem;
            }
            
            .table {
                font-size: 0.85rem;
            }
            
            .table td, .table th {
                padding: 10px 8px;
            }
        }

        /* Additional features */
        .status-indicator {
            width: 12px;
            height: 12px;
            border-radius: 50%;
            display: inline-block;
            margin-right: 5px;
        }

        .status-indicator.paid {
            background-color: var(--success);
            box-shadow: 0 0 5px var(--success);
        }

        .status-indicator.pending {
            background-color: var(--warning);
            box-shadow: 0 0 5px var(--warning);
        }

        .status-indicator.late {
            background-color: var(--danger);
            box-shadow: 0 0 5px var(--danger);
        }

        /* Animated Icons */
        .icon-container {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background-color: rgba(67, 97, 238, 0.1);
            color: var(--primary);
            margin-right: 15px;
            transition: var(--transition);
        }

        .icon-container:hover {
            background-color: var(--primary);
            color: white;
            transform: scale(1.1);
        }

    /* Page transitions */
    .tab-pane {
        transition: opacity 0.3s ease-in-out;
    }

    .tab-pane:not(.show) {
        opacity: 0;
        display: block;
        height: 0;
        overflow: hidden;
    }

    .tab-pane.active.show {
        opacity: 1;
        height: auto;
    }

    /* Table striped effect */
    .table-striped > tbody > tr:nth-of-type(odd) {
        background-color: rgba(0, 0, 0, 0.02);
    }

    /* Progress Bar for Payment Status */
    .payment-progress {
        height: 8px;
        border-radius: 4px;
        overflow: hidden;
        background-color: #e9ecef;
        margin-top: 5px;
    }

    .payment-progress-bar {
        height: 100%;
        background: linear-gradient(90deg, var(--primary-light), var(--primary));
    }

    /* Date formatting */
    .date-badge {
        background-color: rgba(13, 202, 240, 0.1);
        color: var(--primary-dark);
        padding: 5px 10px;
        border-radius: 20px;
        font-size: 0.85rem;
        display: inline-block;
    }

    /* Enhancement for input focus states */
    .form-control:focus, .form-select:focus {
        border-color: var(--primary);
        box-shadow: 0 0 0 0.25rem rgba(67, 97, 238, 0.2);
    }

    /* Print styles for reports */
    @media print {
        body {
            background: white;
            font-size: 12pt;
        }
        
        .container {
            width: 100%;
            max-width: 100%;
            box-shadow: none;
            padding: 0;
        }
        
        .no-print {
            display: none !important;
        }
        
        .table {
            width: 100% !important;
        }
        
        .card {
            border: 1px solid #ddd;
            box-shadow: none;
        }
    }

    /* Custom scrollbar */
    ::-webkit-scrollbar {
        width: 10px;
        height: 10px;
    }

    ::-webkit-scrollbar-track {
        background: #f1f1f1;
        border-radius: 10px;
    }

    ::-webkit-scrollbar-thumb {
        background: #ccc;
        border-radius: 10px;
    }

    ::-webkit-scrollbar-thumb:hover {
        background: #aaa;
    }

    /* Add floating labels for better UX */
    .form-floating {
        position: relative;
    }

    .form-floating > .form-control {
        height: calc(3.5rem + 2px);
        padding: 1rem 0.75rem;
    }

    .form-floating > label {
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        padding: 1rem 0.75rem;
        pointer-events: none;
        border: 1px solid transparent;
        transform-origin: 0 0;
        transition: opacity .1s ease-in-out, transform .1s ease-in-out;
    }

    .form-floating > .form-control:focus ~ label,
    .form-floating > .form-control:not(:placeholder-shown) ~ label {
        opacity: .65;
        transform: scale(.85) translateY(-0.5rem) translateX(0.15rem);
    }

    /* Custom select styling */
    .form-select {
        background-position: right 0.75rem center;
        background-size: 16px 12px;
    }

    /* Font import for system */
    @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap');
    .exquisito_header {
        width: 100%;
        position: fixed;
        top: 0;
        left: 0;
        z-index: 9999;
        transition: var(--transicion);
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
        height: 70px;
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
        margin: 0;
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
        .encantador_enlace::after {
        content: '';
        position: absolute;
        bottom: 6px;
        left: 50%;
        transform: translateX(-50%) scaleX(0);
        width: 20px;
        height: 3px;
        background: linear-gradient(90deg, var(--color-secundario), var(--color-acento));
        border-radius: 3px;
        transition: transform 0.3s ease;
        }
        
        .encantador_enlace.activo::after {
        transform: translateX(-50%) scaleX(1);
        }
        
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
            background-color: var(--color-fondo);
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
            height: 80px;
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
        /* Estilos para el campo de cuota con referencia visual */
    .referencia-automatica {
        background-color: #f8f9fa !important;
        border: 2px dashed #dee2e6 !important;
        color: #6c757d !important;
        font-style: italic !important;
        transition: all 0.3s ease;
    }

    .referencia-automatica:hover {
        background-color: #e9ecef !important;
        border-color: #adb5bd !important;
        color: #495057 !important;
    }

    .referencia-automatica:focus {
        background-color: #ffffff !important;
        border: 2px solid #0d6efd !important;
        color: #212529 !important;
        font-style: normal !important;
        box-shadow: 0 0 0 0.2rem rgba(13, 110, 253, 0.25);
    }

    /* Placeholder personalizado para las sugerencias */
    .referencia-automatica::placeholder {
        color: #6c757d !important;
        font-style: italic;
        font-weight: 500;
    }

    /* Efecto visual cuando el campo tiene sugerencia */
    .form-control.referencia-automatica {
        position: relative;
    }

    .form-control.referencia-automatica::before {
        content: "💡";
        position: absolute;
        right: 10px;
        top: 50%;
        transform: translateY(-50%);
        font-size: 16px;
        opacity: 0.5;
    }

    /* Helper text mejorado */
    #helper-cuota {
        font-size: 0.875rem;
        color: #6c757d;
        font-style: italic;
        margin-top: 0.25rem;
    }

    #helper-cuota.destacado {
        color: #0d6efd;
        font-weight: 500;
    }

    /* Animación suave para transiciones */
    #monto {
        transition: all 0.3s ease;
    }

    /* Indicador visual de que es editable */
    .campo-editable-hint {
        font-size: 0.75rem;
        color: #28a745;
        margin-left: 0.5rem;
        font-weight: 500;
    }

    .campo-editable-hint::before {
        content: "✏️ ";
    }

    /* Estilo para el label cuando hay sugerencia activa */
    label.tiene-sugerencia {
        color: #0d6efd;
        font-weight: 500;
    }
    :root {
                --primary-color: #E91E8C;
                --secondary-color: #8B4789;
                --accent-color: #D91E6C;
                --light-color: #F5B3D9;
                --dark-color: #333;
                --success-color: #28a745;
                --warning-color: #ffc107;
                --danger-color: #dc3545;
                --info-color: #17a2b8;
            }
            :root {
        --color-primario: #E91E8C;
        --color-secundario: #8B4789;
        --color-acento: #D91E6C;
        --color-hover: rgba(233, 30, 140, 0.08);
        --color-texto: #334155;
        --color-texto-claro: #64748b;
        --color-fondo: #ffffff;
        --color-borde: #e2e8f0;
        --sombra-suave: 0 4px 20px rgba(15, 23, 42, 0.08);
        --sombra-media: 0 8px 30px rgba(15, 23, 42, 0.12);
        --transicion: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        --radio: 12px;
        }
            
            * {
                margin: 0;
                padding: 0;
                box-sizing: border-box;
                font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            }
            
            body {
                background-color: #f0f2f5;
                color: var(--dark-color);
                padding-top: 85px; /* Espacio para el header fijo */
            }
            
            .page-wrapper {
                max-width: 1200px;
                margin: 0 auto;
                padding: 20px;
            }
            
            .header-section {
                background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
                color: white;
                padding: 30px;
                border-radius: 12px;
                margin-bottom: 30px;
                box-shadow: 0 8px 20px rgba(0, 0, 0, 0.1);
                text-align: center;
                position: relative;
                overflow: hidden;
            }
            
            .header-section::before {
                content: '';
                position: absolute;
                top: -50%;
                left: -50%;
                width: 200%;
                height: 200%;
                background: radial-gradient(rgba(255, 255, 255, 0.1), transparent 70%);
                z-index: 0;
            }
            
            .header-section h1 {
                font-size: 2.5rem;
                margin-bottom: 10px;
                position: relative;
                z-index: 1;
            }
            
            .header-section p {
                font-size: 1.2rem;
                opacity: 0.9;
                position: relative;
                z-index: 1;
            }
            
            .stats-container {
                display: grid;
                grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
                gap: 20px;
                margin-bottom: 30px;
            }
            
            .stat-card {
                background-color: white;
                border-radius: 10px;
                padding: 20px;
                box-shadow: 0 4px 10px rgba(0, 0, 0, 0.05);
                transition: transform 0.3s, box-shadow 0.3s;
                text-align: center;
            }
            
            .stat-card:hover {
                transform: translateY(-5px);
                box-shadow: 0 8px 15px rgba(0, 0, 0, 0.1);
            }
            
            .stat-icon {
                display: inline-flex;
                width: 60px;
                height: 60px;
                border-radius: 50%;
                background-color: rgba(58, 110, 165, 0.1);
                color: var(--primary-color);
                justify-content: center;
                align-items: center;
                margin-bottom: 15px;
                font-size: 1.8rem;
            }
            
            .stat-card h3 {
                font-size: 2rem;
                color: var(--primary-color);
                margin-bottom: 5px;
            }
            
            .stat-card p {
                color: #777;
                font-size: 0.9rem;
                text-transform: uppercase;
                letter-spacing: 1px;
            }
            
            .table-wrapper {
                background-color: white;
                border-radius: 12px;
                box-shadow: 0 4px 15px rgba(0, 0, 0, 0.05);
                overflow: hidden;
                margin-bottom: 30px;
            }
            
            .client-table {
                width: 100%;
                border-collapse: collapse;
            }
            
            .client-table th {
                background-color: var(--secondary-color);
                color: white;
                padding: 15px;
                text-align: left;
                font-weight: 600;
                position: sticky;
                top: 0;
            }
            
            .client-table td {
                padding: 15px;
                border-bottom: 1px solid #eee;
            }
            
            .client-table tr:hover {
                background-color: rgba(58, 110, 165, 0.05);
            }
            
            .client-table tr:last-child td {
                border-bottom: none;
            }
            
            .status-badge {
                display: inline-block;
                padding: 5px 10px;
                border-radius: 20px;
                font-size: 0.8rem;
                font-weight: 600;
                text-transform: uppercase;
            }
            
            .status-financiamiento {
                background-color: rgba(23, 162, 184, 0.1);
                color: var(--info-color);
            }
            
            .status-reservado {
                background-color: rgba(255, 193, 7, 0.1);
                color: var(--warning-color);
            }
            
            .status-contado {
                background-color: rgba(40, 167, 69, 0.1);
                color: var(--success-color);
            }
            
            .action-buttons {
                display: flex;
                gap: 10px;
            }
            
            .action-btn {
                width: 36px;
                height: 36px;
                display: flex;
                align-items: center;
                justify-content: center;
                border-radius: 8px;
                background-color: #f5f5f5;
                color: #555;
                border: none;
                cursor: pointer;
                transition: all 0.2s;
            }
            
            .action-btn:hover {
                background-color: var(--primary-color);
                color: white;
            }
            
            .action-btn.edit:hover {
                background-color: var(--warning-color);
            }
            
            .action-btn.delete:hover {
                background-color: var(--danger-color);
            }
            
            .pagination-container {
                display: flex;
                justify-content: center;
                margin-top: 30px;
            }
            
            .pagination {
                display: flex;
                list-style: none;
                gap: 5px;
            }
            
            .pagination-item {
                display: flex;
            }
            
            .pagination-link {
                display: flex;
                align-items: center;
                justify-content: center;
                width: 40px;
                height: 40px;
                border-radius: 8px;
                background-color: white;
                color: var(--dark-color);
                text-decoration: none;
                transition: all 0.2s;
                box-shadow: 0 2px 5px rgba(0, 0, 0, 0.05);
            }
            
            .pagination-link:hover, .pagination-link.active {
                background-color: var(--primary-color);
                color: white;
            }
            
            .footer-section {
                text-align: center;
                margin-top: 50px;
                padding: 20px;
                color: #777;
                font-size: 0.9rem;
            }
            
            .btn-container {
                display: flex;
                justify-content: center;
                gap: 15px;
                margin-top: 30px;
            }
            
            .fancy-btn {
                padding: 12px 25px;
                border-radius: 8px;
                border: none;
                font-weight: 600;
                font-size: 1rem;
                cursor: pointer;
                transition: all 0.3s;
                display: flex;
                align-items: center;
                gap: 8px;
            }
            
            .primary-btn {
                background-color: var(--primary-color);
                color: white;
                box-shadow: 0 4px 10px rgba(58, 110, 165, 0.3);
            }
            
            .primary-btn:hover {
                background-color: var(--secondary-color);
                transform: translateY(-2px);
                box-shadow: 0 6px 15px rgba(58, 110, 165, 0.4);
            }
            
            .secondary-btn {
                background-color: white;
                color: var(--dark-color);
                box-shadow: 0 4px 10px rgba(0, 0, 0, 0.05);
            }
            
            .secondary-btn:hover {
                background-color: #f5f5f5;
                transform: translateY(-2px);
                box-shadow: 0 6px 15px rgba(0, 0, 0, 0.08);
            }
            
            .search-section {
                background-color: white;
                border-radius: 12px;
                padding: 20px;
                margin-bottom: 30px;
                box-shadow: 0 4px 15px rgba(0, 0, 0, 0.05);
            }
            
            .search-container {
                display: flex;
                gap: 15px;
            }
            
            .search-input {
                flex: 1;
                padding: 12px 20px;
                border: 1px solid #ddd;
                border-radius: 8px;
                font-size: 1rem;
                transition: all 0.3s;
            }
            
            .search-input:focus {
                outline: none;
                border-color: var(--primary-color);
                box-shadow: 0 0 0 3px rgba(58, 110, 165, 0.1);
            }
            
            .filter-dropdown {
                padding: 12px 20px;
                border: 1px solid #ddd;
                border-radius: 8px;
                font-size: 1rem;
                background-color: white;
                transition: all 0.3s;
            }
            
            .filter-dropdown:focus {
                outline: none;
                border-color: var(--primary-color);
                box-shadow: 0 0 0 3px rgba(58, 110, 165, 0.1);
            }
            
            @media (max-width: 768px) {
                .stats-container {
                    grid-template-columns: 1fr;
                }
                
                .table-wrapper {
                    overflow-x: auto;
                }
                
                .header-section h1 {
                    font-size: 2rem;
                }
                
                .search-container {
                    flex-direction: column;
                }
                
                .btn-container {
                    flex-direction: column;
                    align-items: center;
                }
            }
            
            .exquisito_header {
                width: 100%;
                position: fixed;
                top: 0;
                left: 0;
                z-index: 9999;
                transition: var(--transicion);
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
            
            .exquisito_header.scrolled .lujoso_navbar {
                height: 70px;
                background-color: rgba(255, 255, 255, 0.98);
                box-shadow: var(--sombra-media);
                border-bottom: 1px solid var(--color-borde);
            }
            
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
                height: 70px;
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
            
            .elegante_navegacion {
                display: flex;
                align-items: center;
            }
            
            .majestuoso_menu {
                display: flex;
                list-style: none;
                margin: 0px;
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
            
            .icono_elegante {
                margin-right: 8px;
                transition: var(--transicion);
            }
            
            .encantador_enlace:hover .icono_elegante {
                transform: translateY(-2px);
            }
            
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
            
            /* ===== MENÚ HAMBURGUESA - CORRECCIONES ===== */
            .icono_hamburguesa {
                display: none;
                background: none;
                border: none;
                cursor: pointer;
                padding: 8px;
                z-index: 101;
                position: relative;
                flex-direction: column;
                justify-content: center;
                align-items: center;
                width: 40px;
                height: 40px;
                border-radius: 8px;
                transition: var(--transicion);
            }
            
            .icono_hamburguesa:hover {
                background-color: var(--color-hover);
            }
            
            .hamburguesa_linea {
                display: block;
                width: 25px;
                height: 3px;
                margin: 3px 0;
                background-color: var(--color-texto);
                border-radius: 3px;
                transition: var(--transicion);
                transform-origin: center;
            }
            
            /* Animación del botón hamburguesa cuando está activo */
            .icono_hamburguesa.activo .hamburguesa_linea:nth-child(1) {
                transform: rotate(45deg) translate(6px, 6px);
            }
            
            .icono_hamburguesa.activo .hamburguesa_linea:nth-child(2) {
                opacity: 0;
            }
            
            .icono_hamburguesa.activo .hamburguesa_linea:nth-child(3) {
                transform: rotate(-45deg) translate(6px, -6px);
            }
            
            /* Overlay para móvil */
            .discreto_overlay {
                position: fixed;
                top: 0;
                left: 0;
                width: 100%;
                height: 100vh;
                background-color: rgba(15, 23, 42, 0.5);
                backdrop-filter: blur(3px);
                opacity: 0;
                visibility: hidden;
                transition: var(--transicion);
                z-index: 98;
            }
            
            .discreto_overlay.visible {
                opacity: 1;
                visibility: visible;
            }
            
            /* Prevenir scroll cuando el menú está abierto */
            body.menu_abierto {
                overflow: hidden;
            }
            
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
            
            /* ===== RESPONSIVE - MÓVIL ===== */
            @media (max-width: 900px) {
                .icono_hamburguesa {
                    display: flex;
                }
                
                .elegante_navegacion {
                    position: fixed;
                    top: 0;
                    right: 0;
                    width: 320px;
                    max-width: 85vw;
                    height: 100vh;
                    background-color: rgba(255, 255, 255, 0.98);
                    backdrop-filter: blur(12px);
                    box-shadow: -5px 0 30px rgba(15, 23, 42, 0.15);
                    flex-direction: column;
                    justify-content: flex-start;
                    padding: 100px 30px 30px;
                    transform: translateX(100%);
                    transition: var(--transicion);
                    z-index: 99;
                    overflow-y: auto;
                }
                
                .elegante_navegacion.menu_visible {
                    transform: translateX(0);
                }
                
                .majestuoso_menu {
                    flex-direction: column;
                    width: 100%;
                    margin: 0;
                    padding: 0;
                    opacity: 1;
                    transform: translateY(0);
                }
                
                .elegante_navegacion.menu_visible .majestuoso_menu {
                    opacity: 1;
                    transform: translateY(0);
                    transition-delay: 0.1s;
                }
                
                .distinguido_item {
                    margin: 8px 0;
                    width: 100%;
                }
                
                .encantador_enlace {
                    width: 100%;
                    padding: 15px 20px;
                    font-size: 16px;
                    color: var(--color-texto);
                    border-radius: var(--radio);
                    justify-content: flex-start;
                }
                
                .encantador_enlace:hover {
                    background-color: var(--color-hover);
                }
                
                .fascinante_acciones {
                    margin-left: 0;
                    margin-top: 20px;
                    flex-direction: column;
                    width: 100%;
                }
                
                .espectacular_boton {
                    width: 100%;
                    justify-content: center;
                    margin-bottom: 10px;
                }
            }
            
            @media (max-width: 480px) {
                .logo_imagen {
                    height: 80px;
                }
                
                .logo_texto {
                    font-size: 18px;
                }
                
                .elegante_navegacion {
                    width: 100vw;
                    right: 0;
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
            
            /* Estilos para botones de comprobante */
            .btn-group-sm .btn {
                padding: 4px 8px;
                font-size: 0.85rem;
            }

            .btn-info {
                background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
                border: none;
            }

            .btn-info:hover {
                background: linear-gradient(135deg, #764ba2 0%, #667eea 100%);
                transform: translateY(-2px);
                box-shadow: 0 4px 8px rgba(102, 126, 234, 0.4);
            }

            /* Badge de estado */
            .badge.bg-secondary {
                background: linear-gradient(135deg, #868f96 0%, #596164 100%) !important;
            }
            
        
.d-flex.flex-wrap.gap-1 {
    display: flex !important;
    flex-wrap: wrap !important;
    gap: 0.25rem !important;
    align-items: center !important;
}
</style> <!-- ✅ ESTE ES EL CIERRE EXISTENTE -->
        </style>
    </head>
    <body>
    <header class="exquisito_header" id="header_principal">
        <div class="divino_contenedor">
        <nav class="lujoso_navbar">
            <a href="loginguindales.php" class="brillante_logo">
            <img src="beatriz.png" alt="Tu Logo" class="logo_imagen" id="logo_img">
            </a>
            
            <button class="icono_hamburguesa" id="boton_menu">
            <span class="hamburguesa_linea"></span>
            <span class="hamburguesa_linea"></span>
            <span class="hamburguesa_linea"></span>
            </button>
            
            <div class="discreto_overlay"></div>
            
            <div class="elegante_navegacion" id="nav_principal">
                <ul class="majestuoso_menu">
                    <li class="distinguido_item">
                        <a href="victordash.php" class="encantador_enlace">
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
                        <a href="victorlotes.php" class="encantador_enlace">
                            <svg class="icono_elegante" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path>
                                <circle cx="12" cy="10" r="3"></circle>
                            </svg>
                            Lotes
                        </a>
                    </li>
                    <li class="distinguido_item">
                        <a href="victorcliente.php" class="encantador_enlace">
                            <svg class="icono_elegante" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                                <circle cx="12" cy="7" r="4"></circle>
                            </svg>
                            Clientes
                        </a>
                    </li>
                    <li class="distinguido_item">
                        <a href="victorcobranza.php" class="encantador_enlace activo">
                            <svg class="icono_elegante" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <rect x="2" y="4" width="20" height="16" rx="2" ry="2"></rect>
                                <line x1="12" y1="16" x2="12" y2="16"></line>
                                <path d="M6 10h.01M6 16h.01M12 10h.01M18 10h.01M18 16h.01"></path>
                                <path d="M2 10h20"></path>
                            </svg>
                            Cobranza
                        </a>
                    </li>
                    <!-- ✅ AGREGAR ESTE ENLACE AQUÍ -->
                    <li class="distinguido_item">
                        <a href="boletacobranzavictor.php" class="encantador_enlace">
                            <svg class="icono_elegante" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                                <polyline points="14 2 14 8 20 8"/>
                                <line x1="16" y1="13" x2="8" y2="13"/>
                                <line x1="16" y1="17" x2="8" y2="17"/>
                            </svg>
                            Boletas
                        </a>
                    </li>
                    <!-- ✅ FIN DEL ENLACE -->
                    <li class="distinguido_item">
                        <a href="victoringresos.php" class="encantador_enlace">
                            <svg class="icono_elegante" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <line x1="12" y1="19" x2="12" y2="5"></line>
                                <polyline points="5 12 12 5 19 12"></polyline>
                            </svg>
                            Ingreso
                        </a>
                    </li>
                    <li class="distinguido_item">
                        <a href="victoregresos.php" class="encantador_enlace">
                            <svg class="icono_elegante" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <line x1="12" y1="5" x2="12" y2="19"></line>
                                <polyline points="19 12 12 19 5 12"></polyline>
                            </svg>
                            Egreso
                        </a>
                    </li>
                    <li class="distinguido_item">
                        <a href="victorflujo_caja.php" class="encantador_enlace">
                            <svg class="icono_elegante" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M22 12h-4l-3 9L9 3l-3 9H2"></path>
                            </svg>
                            Caja
                        </a>
                    </li>

                    <li class="distinguido_item">
                        <a href="victordocumento.php" class="encantador_enlace">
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
        <div class="alert alert-info" style="margin-top: 20px; margin-bottom: 20px;">
        <strong>Usuario:</strong> <?php echo htmlspecialchars($_SESSION['usuario']); ?> 
        <strong>Rol:</strong> <?php echo htmlspecialchars($_SESSION['rol']); ?>
        <?php if (isset($_SESSION['asesor_nombre'])): ?>
            <strong>Asesor:</strong> <?php echo htmlspecialchars($_SESSION['asesor_nombre']); ?>
        <?php endif; ?>
        <?php if (!puedeVerTodo()): ?>
            <span class="badge bg-warning">Solo puede ver sus propias cobranzas</span>
        <?php endif; ?>
        </div>
        <h1 class="text-center mb-4">Sistema de Cobranza</h1>
        
        <?php if (!empty($_pago_flash)): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <?php echo htmlspecialchars($_pago_flash); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

                <?php if (!empty($mensaje)): ?>
            <div class="alert alert-success" role="alert">
                <?php echo $mensaje; ?>
            </div>
        <?php endif; ?>
        
        <?php if (!empty($error)): ?>
            <div class="alert alert-danger" role="alert">
                <?php echo $error; ?>
            </div>
        <?php endif; ?>
        
        <ul class="nav nav-tabs" id="myTab" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active" id="registro-tab" data-bs-toggle="tab" data-bs-target="#registro" type="button" role="tab" aria-controls="registro" aria-selected="true">Registro de Pagos</button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="resumen-tab" data-bs-toggle="tab" data-bs-target="#resumen" type="button" role="tab" aria-controls="resumen" aria-selected="false">Resumen de Clientes</button>
            </li>
        </ul>
        
        <div class="tab-content" id="myTabContent">
            <div class="tab-pane fade show active" id="registro" role="tabpanel" aria-labelledby="registro-tab">
    <div class="card mb-4">
        <div class="card-header bg-primary text-white">
            <h3 class="mb-0" style="color:white;">Buscar Cliente</h3>
        </div>
        <div class="card-body">
            <!-- ✅ NUEVO: Pestañas para seleccionar tipo de búsqueda -->
            <ul class="nav nav-pills mb-3" id="busqueda-tabs" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active" id="buscar-dni-tab" data-bs-toggle="pill" 
                            data-bs-target="#buscar-dni-content" type="button" role="tab">
                        <i class="bi bi-person-vcard"></i> Por DNI
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="buscar-lote-tab" data-bs-toggle="pill" 
                            data-bs-target="#buscar-lote-content" type="button" role="tab">
                        <i class="bi bi-geo-alt"></i> Por Manzana-Lote
                    </button>
                </li>
            </ul>

            <div class="tab-content" id="busqueda-tabContent">
                <!-- ✅ Búsqueda por DNI (original) -->
                <div class="tab-pane fade show active" id="buscar-dni-content" role="tabpanel">
                    <form method="POST" action="">
                        <div class="row mb-3">
                            <div class="col-md-8">
                                <label for="dni_busqueda" class="form-label">DNI del Cliente</label>
                                <input type="text" class="form-control" id="dni_busqueda" name="dni_busqueda" 
                                    placeholder="Ej: 12345678" required>
                            </div>
                            <div class="col-md-4 d-flex align-items-end">
                                <button type="submit" name="buscar_dni" class="btn btn-primary w-100">
                                    <i class="bi bi-search"></i> Buscar
                                </button>
                            </div>
                        </div>
                    </form>
                </div>

                <!-- ✅ NUEVA: Búsqueda por Manzana-Lote -->
                <div class="tab-pane fade" id="buscar-lote-content" role="tabpanel">
                    <form method="POST" action="">
                        <div class="row mb-3">
                            <div class="col-md-4">
                                <label for="manzana_busqueda" class="form-label">Manzana</label>
                                <input type="text" class="form-control" id="manzana_busqueda" name="manzana_busqueda" 
                                    placeholder="Ej: M" required style="text-transform: uppercase;">
                            </div>
                            <div class="col-md-4">
                                <label for="lote_busqueda" class="form-label">Lote</label>
                                <input type="text" class="form-control" id="lote_busqueda" name="lote_busqueda" 
                                    placeholder="Ej: 4" required>
                            </div>
                            <div class="col-md-4 d-flex align-items-end">
                                <button type="submit" name="buscar_lote" class="btn btn-success w-100">
                                    <i class="bi bi-search"></i> Buscar Lote
                                </button>
                            </div>
                        </div>
                        <div class="alert alert-info" style="font-size: 0.9rem;">
                            <i class="bi bi-info-circle"></i> 
                            <strong>Ejemplo:</strong> Manzana "M", Lote "4" buscará el lote M-4
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

                <?php if ($mostrarSelectorLotes && !empty($multipleLotes)): ?>
                <div class="card mb-4">
                    <div class="card-header bg-warning text-dark">
                        <h3 class="mb-0">Seleccionar Lote</h3>
                    </div>
                    <div class="card-body">
                        <p class="alert alert-info">Este cliente tiene múltiples lotes. Por favor, seleccione el lote que desea administrar:</p>
                        
                        <div class="table-responsive">
                            <table class="table table-striped table-hover">
                                <thead>
                                    <tr>
                                        <th>Manzana</th>
                                        <th>Lote</th>
                                        <th>Precio</th>
                                        <th>Estado</th>
                                        <th>Total Pagado</th>
                                        <th>Acción</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($multipleLotes as $lote): ?>
                                                                                <tr>
                                            <td><?php echo htmlspecialchars($lote['manzana']); ?></td>
                                            <td><?php echo htmlspecialchars($lote['lote']); ?></td>
                                            <td>S/. <?php echo formatearMonto($lote['precio_lote'], 2); ?></td>
                                            <td><?php echo htmlspecialchars($lote['estado']); ?></td>
                                            <td>S/. <?php echo formatearMonto($lote['total_pagado'], 2); ?></td>
                                            <td>
                                                <form method="POST" action="">
                                                    <input type="hidden" name="cliente_id" value="<?php echo $lote['id']; ?>">
                                                    <button type="submit" name="seleccionar_lote" class="btn btn-primary btn-sm">
                                                        <i class="bi bi-check-circle"></i> Seleccionar
                                                    </button>
                                                </form>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <div class="alert alert-info">
                                No hay registros de pagos para este cliente.
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <?php if ($mostrarFormulario && $clienteEncontrado): ?>
                <div class="card mb-4">
                    <div class="card-header bg-success text-white">
                        <h3 class="mb-0">Datos del Cliente</h3>
                    </div>
                    <div class="card-body">
                        <div class="row client-info">
                            <div class="col-md-4">
                                <p><strong>Nombres:</strong> <?php echo htmlspecialchars($clienteEncontrado['nombres']); ?></p>
                                <p><strong>Apellidos:</strong> <?php echo htmlspecialchars($clienteEncontrado['apellidos']); ?></p>
                                <p><strong>DNI:</strong> <?php echo htmlspecialchars($clienteEncontrado['dni']); ?></p>
                            </div>
                            <div class="col-md-4">
                                <p><strong>Manzana:</strong> <?php echo htmlspecialchars($clienteEncontrado['manzana']); ?></p>
                                <p><strong>Lote:</strong> <?php echo htmlspecialchars($clienteEncontrado['lote']); ?></p>
                                <p><strong>Precio del Lote:</strong> S/. <?php echo number_format($clienteEncontrado['precio_lote'], 2, '.', ','); ?></p>
                            </div>
                            <div class="col-md-4">
                                <?php
                            $__pagoPct = $clienteEncontrado['precio_lote'] > 0
                                ? ($clienteEncontrado['total_pagado'] / $clienteEncontrado['precio_lote'] * 100)
                                : 0;
                            ?>
                                <p><strong>Cuota Mensual:</strong>
                                    <?php if ($__pagoPct >= 100): ?>
                                        <span class="badge bg-success">&#8212; Saldo cancelado</span>
                                    <?php else: ?>
                                        S/. <?php echo number_format($clienteEncontrado['cuota_mensual'], 2, '.', ','); ?>
                                    <?php endif; ?>
                                </p>
                                <p><strong>Estado:</strong> <?php echo htmlspecialchars($clienteEncontrado['estado']); ?></p>
                                <p><strong>Asesor:</strong> <?php echo htmlspecialchars($clienteEncontrado['asesor'] ?? ''); ?></p>
                                <?php if (!empty($clienteEncontrado['cotitular_nombres'])): ?>
                                <p><strong>Co-titular:</strong> <?php echo htmlspecialchars($clienteEncontrado['cotitular_nombres'] . ' ' . $clienteEncontrado['cotitular_apellidos']); ?>
                                    <?php if (!empty($clienteEncontrado['cotitular_dni'])): ?> &mdash; DNI: <?php echo htmlspecialchars($clienteEncontrado['cotitular_dni']); ?><?php endif; ?>
                                    <?php if (!empty($clienteEncontrado['cotitular_telefono'])): ?> &mdash; Tel: <?php echo htmlspecialchars($clienteEncontrado['cotitular_telefono']); ?><?php endif; ?>
                                </p>
                                <?php endif; ?>
                            </div>
                            <?php
                            $__tp  = floatval($clienteEncontrado['total_pagado'] ?? 0);
                            $__pl  = floatval($clienteEncontrado['precio_lote']);
                            $__res = max(0, $__pl - $__tp);
                            $__pct = $__pl > 0 ? min(100, round($__tp / $__pl * 100)) : 0;
                            ?>
                            <div class="col-12 mt-2">
                                <div class="card border-0 bg-light p-2">
                                    <div class="row text-center g-2">
                                        <div class="col-4">
                                            <div class="small text-muted">Total Lote</div>
                                            <div class="fw-bold">S/. <?php echo number_format($__pl, 2, '.', ','); ?></div>
                                        </div>
                                        <div class="col-4">
                                            <div class="small text-muted">Pagado</div>
                                            <div class="fw-bold text-success">S/. <?php echo number_format($__tp, 2, '.', ','); ?></div>
                                        </div>
                                        <div class="col-4">
                                            <div class="small text-muted">Saldo Pendiente</div>
                                            <div class="fw-bold <?php echo $__res > 0 ? 'text-danger' : 'text-success'; ?>">S/. <?php echo number_format($__res, 2, '.', ','); ?></div>
                                        </div>
                                    </div>
                                    <div class="progress mt-2" style="height:10px;" title="<?php echo $__pct; ?>% pagado">
                                        <div class="progress-bar bg-success" style="width:<?php echo $__pct; ?>%"></div>
                                        <div class="progress-bar bg-danger" style="width:<?php echo 100-$__pct; ?>%"></div>
                                    </div>
                                    <div class="text-center mt-1"><small class="text-muted"><?php echo $__pct; ?>% pagado</small></div>
                                </div>
                            </div>
                        </div>

                        <?php if (!empty($_pago_flash ?? '')): ?>
                        <div class="alert alert-success alert-dismissible fade show mt-3" role="alert">
                            <?php echo htmlspecialchars($_pago_flash); ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                        <?php endif; ?>
                        <?php if (!empty($mensaje)): ?>
                        <div class="alert alert-success alert-dismissible fade show mt-3" role="alert">
                            <?php echo $mensaje; ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                        <?php endif; ?>
                        <?php if (!empty($error)): ?>
                        <div class="alert alert-danger alert-dismissible fade show mt-3" role="alert">
                            <?php echo $error; ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                        <?php endif; ?>

                        <h4 class="mt-4 mb-3">Registrar Pago</h4>
                        <form method="POST" action="" enctype="multipart/form-data">
                            <input type="hidden" name="cliente_dni" value="<?php echo htmlspecialchars($clienteEncontrado['dni']); ?>">
                            <input type="hidden" name="cliente_lote_id" value="<?php echo $clienteEncontrado['id']; ?>">

                            <div class="row mb-3">
                                <div class="col-md-3">
                                    <label for="fecha_pago" class="form-label">Fecha de Pago</label>
                                    <input type="date" class="form-control" id="fecha_pago" name="fecha_pago" value="<?php echo date('Y-m-d'); ?>" required>
                                </div>
                                <div class="col-md-3">
                                    <label for="monto" class="form-label" id="label-monto">
                                        Cuota <small class="text-muted">(editable)</small>
                                        <span class="campo-editable-hint" id="hint-editable" style="display:none;">editable</span>
                                    </label>
                                    <div class="input-group">
                                        <input type="text" inputmode="decimal" class="form-control" id="monto" name="monto" placeholder="Ingrese el monto" required>
                                        <button type="button" class="btn btn-outline-secondary btn-sm" id="btn-resetear-cuota" style="display:none;" onclick="resetearCuotaAutomatica()" title="Volver a cuota automática">🔄</button>
                                    </div>
                                    <small id="helper-cuota" class="form-text text-muted">💡 El valor sugerido aparecerá como referencia</small>
                                </div>
                                <div class="col-md-3">
                                    <label for="estado" class="form-label">Estado</label>
                                    <select class="form-select" id="estado" name="estado" onchange="mostrarCamposAdicionales()" required>
                                        <option value="pagado">Pago Regular de Cuota</option>
                                        <option value="amortizacion">💰 Amortización (Abono a Capital)</option>
                                        <option value="financiado">Financiado (Nuevo/Cambio)</option>
                                        <option value="contado">Al Contado</option>
                                        <option value="reservado">Reservado</option>
                                        <option value="ajuste_cuota">Ajustar Cuota Mensual</option>
                                    </select>
                                </div>
                                <div class="col-md-3">
                                    <label for="tipo_comprobante_emitir" class="form-label"><i class="bi bi-receipt"></i> Tipo de Comprobante</label>
                                    <select class="form-select" id="tipo_comprobante_emitir" name="tipo_comprobante_emitir" onchange="toggleDatosFacturacion()">
                                        <option value="" selected>No generar</option>
                                        <option value="03">Boleta Electrónica</option>
                                        <option value="01">Factura Electrónica</option>
                                        <option value="nota_venta">Nota de Venta (Sin SUNAT)</option>
                                    </select>
                                    <small class="text-muted"><i class="bi bi-info-circle"></i> Se enviará a SUNAT automáticamente</small>
                                </div>
                            </div>

                            <div class="row mb-3" id="tipo_operacion_boleta_container" style="display:none;">
                                <div class="col-md-4">
                                    <label for="tipo_operacion_boleta" class="form-label">Operación con IGV (Boleta)</label>
                                    <select class="form-select" id="tipo_operacion_boleta" name="tipo_operacion_boleta" onchange="recalcularTotalesBoleta()">
                                        <option value="con_igv" selected>CON IGV (18%)</option>
                                        <option value="sin_igv">SIN IGV (Exonerado/Inafecto)</option>
                                    </select>
                                </div>
                                <div class="col-md-4" id="tipo_exoneracion_boleta_container" style="display:none;">
                                    <label for="tipo_exoneracion_boleta" class="form-label">Tipo de Exoneración</label>
                                    <select class="form-select" id="tipo_exoneracion_boleta" name="tipo_exoneracion_boleta">
                                        <option value="">No aplica</option>
                                        <option value="exonerado">Exonerado</option>
                                        <option value="inafecto">Inafecto</option>
                                        <option value="gratuito">Gratuito</option>
                                    </select>
                                </div>
                            </div>

                            <div id="campos_facturacion" style="display:none; border:2px solid #0d6efd; border-radius:10px; padding:20px; margin-bottom:20px; background-color:#f0f8ff;">
                                <h5 class="text-primary mb-3"><i class="bi bi-building"></i> Datos para Facturación <small class="text-muted">(Requerido por SUNAT)</small></h5>
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label for="cliente_ruc" class="form-label">RUC <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control" id="cliente_ruc" name="cliente_ruc" maxlength="11" placeholder="11 dígitos">
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label for="cliente_razon_social" class="form-label">Razón Social <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control" id="cliente_razon_social" name="cliente_razon_social" placeholder="Nombre empresa">
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label for="cliente_direccion_fiscal" class="form-label">Dirección Fiscal <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control" id="cliente_direccion_fiscal" name="cliente_direccion_fiscal" placeholder="Dirección">
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <label for="cliente_departamento_fiscal" class="form-label">Departamento</label>
                                        <input type="text" class="form-control" id="cliente_departamento_fiscal" name="cliente_departamento_fiscal" value="JUNIN">
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <label for="cliente_provincia_fiscal" class="form-label">Provincia</label>
                                        <input type="text" class="form-control" id="cliente_provincia_fiscal" name="cliente_provincia_fiscal" value="HUANCAYO">
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <label for="cliente_distrito_fiscal" class="form-label">Distrito</label>
                                        <input type="text" class="form-control" id="cliente_distrito_fiscal" name="cliente_distrito_fiscal" value="SICAYA">
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <label for="cliente_ubigeo_fiscal" class="form-label">Ubigeo</label>
                                        <input type="text" class="form-control" id="cliente_ubigeo_fiscal" name="cliente_ubigeo_fiscal" value="120104">
                                    </div>
                                </div>
                            </div>

                            <div class="row mb-3" id="campo-inicial" style="display:none;">
                                <div class="col-md-4">
                                    <label for="pago_inicial" class="form-label">Pago Inicial</label>
                                    <input type="text" inputmode="decimal" class="form-control" id="pago_inicial" name="pago_inicial" placeholder="Monto de pago inicial">
                                </div>
                                <div class="col-md-4" id="campo-cuotas">
                                    <label for="numero_cuotas_financiamiento" class="form-label">N° Cuotas</label>
                                    <select class="form-select" id="numero_cuotas_financiamiento" name="numero_cuotas" onchange="calcularCuotaFinanciamiento()">
                                        <option value="1">1 cuota</option>
                                        <option value="2">2 cuotas</option>
                                        <option value="3">3 cuotas</option>
                                        <option value="4">4 cuotas</option>
                                        <option value="5">5 cuotas</option>
                                        <option value="6">6 cuotas</option>
                                        <option value="7">7 cuotas</option>
                                        <option value="8">8 cuotas</option>
                                        <option value="9">9 cuotas</option>
                                        <option value="10">10 cuotas</option>
                                        <option value="11">11 cuotas</option>
                                        <option value="12" selected>12 cuotas</option>
                                        <option value="13">13 cuotas</option>
                                        <option value="14">14 cuotas</option>
                                        <option value="15">15 cuotas</option>
                                        <option value="16">16 cuotas</option>
                                        <option value="17">17 cuotas</option>
                                        <option value="18">18 cuotas</option>
                                        <option value="19">19 cuotas</option>
                                        <option value="20">20 cuotas</option>
                                        <option value="21">21 cuotas</option>
                                        <option value="22">22 cuotas</option>
                                        <option value="23">23 cuotas</option>
                                        <option value="24">24 cuotas</option>
                                    </select>
                                </div>
                                <div class="col-md-4" id="campo-interes">
                                    <label for="tasa_interes" class="form-label">Tasa Interés (% anual)</label>
                                    <input type="number" step="0.01" class="form-control" id="tasa_interes" name="tasa_interes" placeholder="Ej: 12.5 (opcional)">
                                    <small class="text-muted">Opcional. Se calculará interés compuesto.</small>
                                </div>
                            </div>

                            <div class="row mb-3" id="campo-reserva" style="display:none;">
                                <div class="col-md-4">
                                    <label for="monto_reserva" class="form-label">Monto de Reserva</label>
                                    <input type="text" inputmode="decimal" class="form-control" id="monto_reserva" name="monto_reserva" placeholder="Ingrese el monto de reserva">
                                </div>
                            </div>

                            <div class="alert alert-info" id="amort-restante-card" style="display:none;">
                                <strong>Saldo restante a capital:</strong> <span id="amort-restante-valor">S/ 0.00</span>
                            </div>

                            <div class="row mb-3">
                                <div class="col-md-12">
                                    <label for="notas" class="form-label">Notas</label>
                                    <textarea class="form-control" id="notas" name="notas" rows="2" placeholder="Observaciones adicionales..."></textarea>
                                </div>
                            </div>

                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label for="doc_adjunto" class="form-label"><i class="bi bi-paperclip"></i> Adjuntar Comprobantes (opcional)</label>
                                    <input type="file" class="form-control" id="doc_adjunto" name="doc_adjunto[]" accept=".jpg,.jpeg,.png,.webp,.pdf" multiple>
                                    <small class="text-muted">JPG, PNG, WEBP o PDF · Máx 10MB por archivo · Puedes seleccionar varios archivos a la vez.</small>
                                </div>
                            </div>

                            <div class="d-flex gap-2 flex-wrap">
                                <button type="submit" name="registrar_pago" class="btn btn-primary">
                                    <i class="bi bi-save"></i> Registrar Pago
                                </button>
                                <button type="button" class="btn btn-info text-white" onclick="abrirCronogramaGrafico()">
                                    <i class="bi bi-bar-chart-line"></i> Ver Cronograma
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                <div class="card mb-4">
                    <div class="card-header bg-info text-white">
                        <h3 class="mb-0">Historial de Pagos</h3>
                    </div>
                    <div class="card-body">
                        <?php if (count($historialPagos) > 0): ?>
                        <div class="table-responsive">
                            <table class="table table-striped table-hover table-sm">
                                <thead class="table-dark">
                                    <tr>
                                        <th>#</th>
                                        <th>Fecha Pago</th>
                                        <th>Fecha Límite de Pago</th>
                                        <th>Monto</th>
                                        <th>Estado</th>
                                        <th>Notas</th>
                                        <th>Archivo</th>
                                        <th>Acciones</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($historialPagos as $pago): ?>
                                    <tr>
                                        <td><?php echo $pago['id']; ?></td>
                                        <td><?php echo date('d/m/Y', strtotime($pago['fecha_pago'])); ?></td>
                                        <td><?php
                                        $_flp = $clienteEncontrado['fecha_limite_pago'] ?? null;
                                        if ($_flp && $_flp !== '0000-00-00') {
                                            $color = strtotime($_flp) < time() ? 'danger' : 'success';
                                            echo '<span class="badge bg-' . $color . '">' . date('d/m/Y', strtotime($_flp)) . '</span>';
                                        } else { echo '<span class="text-muted">—</span>'; }
                                        ?></td>
                                        <td>S/. <?php echo formatearMonto($pago['monto'], 2); ?></td>
                                        <td>
                                            <?php if ($pago['es_pago_inicial']): ?>
                                                <span class="badge bg-warning text-dark">Pago Inicial</span>
                                            <?php elseif ($pago['es_reserva']): ?>
                                                <span class="badge bg-secondary">Reserva</span>
                                            <?php else: ?>
                                                <span class="badge bg-success"><?php echo ucfirst(htmlspecialchars($pago['estado'])); ?></span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                        <?php
                                        $notasTxt = trim($pago['notas'] ?? '');
                                        if ($notasTxt !== ''):
                                            $notasPartes = array_filter(array_map('trim', explode('|', $notasTxt)));
                                        endif;
                                        ?>
                                        <?php if (!empty($notasPartes)): ?>
                                        <ul class="mb-0 ps-3" style="font-size:0.8rem;">
                                            <?php foreach ($notasPartes as $parte): ?>
                                            <li><?php echo htmlspecialchars($parte); ?></li>
                                            <?php endforeach; ?>
                                        </ul>
                                        <?php else: ?>
                                        <small class="text-muted">—</small>
                                        <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php
                                            $archsNuevos   = $archivosXPago[$pago['id']] ?? [];
                                            $archLegacy    = !empty($pago['archivo_comprobante']) ? [$pago['archivo_comprobante']] : [];
                                            $todosArchivos = array_values(array_unique(array_merge($archsNuevos, $archLegacy)));
                                            ?>
                                            <?php if (!empty($todosArchivos)): ?>
                                                <div class="d-flex flex-column gap-1">
                                                    <?php foreach ($todosArchivos as $idx => $arch): ?>
                                                    <?php $extArch = strtolower(pathinfo($arch, PATHINFO_EXTENSION)); ?>
                                                    <a href="uploads/comprobantes_manuales/<?php echo htmlspecialchars($arch); ?>" target="_blank" class="btn btn-sm btn-outline-success py-0 px-2" style="font-size:.75rem;">
                                                        <?php echo $extArch === 'pdf' ? '<i class="bi bi-file-pdf"></i>' : '<i class="bi bi-image"></i>'; ?>
                                                        Archivo <?php echo $idx + 1; ?>
                                                    </a>
                                                    <?php endforeach; ?>
                                                    <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2 mt-1" style="font-size:.75rem;" onclick="abrirSubirComprobante(<?php echo $pago['id']; ?>)" title="Agregar más archivos">
                                                        <i class="bi bi-plus-circle"></i> Agregar
                                                    </button>
                                                </div>
                                            <?php else: ?>
                                                <button type="button" class="btn btn-sm btn-outline-primary" onclick="abrirSubirComprobante(<?php echo $pago['id']; ?>)">
                                                    <i class="bi bi-upload"></i> Subir
                                                </button>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <div class="d-flex flex-wrap gap-1">
                                                <button type="button" class="btn btn-sm btn-warning"
                                                    onclick="editarPagoHistorial(
                                                        <?php echo $pago['id']; ?>,
                                                        '<?php echo $pago['fecha_pago']; ?>',
                                                        <?php echo $pago['monto']; ?>,
                                                        '<?php echo addslashes($clienteEncontrado['nombres'] . ' ' . $clienteEncontrado['apellidos']); ?>',
                                                        <?php echo json_encode($pago['notas'] ?? ''); ?>
                                                    )" title="Editar pago">
                                                    <i class="bi bi-pencil"></i>
                                                </button>
                                                <form method="POST" action="" style="display:inline;"
                                                    onsubmit="return confirm('¿Eliminar este pago de S/. <?php echo formatearMonto($pago['monto'], 2); ?>? Esta acción no se puede deshacer.')">
                                                    <input type="hidden" name="pago_id_eliminar" value="<?php echo $pago['id']; ?>">
                                                    <button type="submit" name="eliminar_pago" class="btn btn-sm btn-danger" title="Eliminar pago">
                                                        <i class="bi bi-trash"></i>
                                                    </button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <?php else: ?>
                        <div class="alert alert-info">No hay registros de pagos para este cliente.</div>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endif; ?>
            </div>

            <div class="tab-pane fade" id="resumen" role="tabpanel" aria-labelledby="resumen-tab">
                <div class="card">
                    <div class="card-header bg-dark text-white">
                        <h3 class="mb-0" style="color:white;">Resumen de Clientes</h3>
                    </div>
                    <div class="card-body">
                        <?php if (count($todosLosClientes) > 0): ?>
                            <div class="table-responsive">
                                <table class="table table-striped table-hover" id="tablaClientes">
                                    <thead>
                                        <tr>
                                            <th>Apellidos</th>
                                            <th>Nombres</th>
                                            <th>DNI</th>
                                            <th>Manzana</th>
                                            <th>Lote</th>
                                            <th>Precio Lote</th>
                                            <th>Cuota</th>
                                            <th>F. Límite Pago</th>
                                            <th>Fecha de Pago</th>
                                            <th>Estado</th>
                                            <th>Total Pagado</th>
                                            <th>Acciones</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php 
                                        $clientesYaMostrados = [];
                                        
                                        foreach ($todosLosClientes as $cliente): 
                                            if (!in_array($cliente['id'], $clientesYaMostrados)):
                                                $clientesYaMostrados[] = $cliente['id'];
                                        ?>
                                            <tr>
                                                <td><?php echo $cliente['apellidos']; ?></td>
                                                <td><?php echo $cliente['nombres']; ?></td>
                                                <td><?php echo $cliente['dni']; ?></td>
                                                <td><?php echo $cliente['manzana']; ?></td>
                                                <td><?php echo $cliente['lote']; ?></td>
                                                <td>S/. <?php echo formatearMonto($cliente['precio_lote']); ?></td>
                                                <td>S/. <?php echo formatearMonto($cliente['cuota_mensual'], 2); ?></td>
                                                <td>
                                                <?php if (!empty($cliente['fecha_limite_pago'])): ?>
                                                    <?php
                                                        $hoy = date('Y-m-d');
                                                        $limite = $cliente['fecha_limite_pago'];
                                                        $claseColor = ($limite < $hoy) ? 'text-danger fw-bold' : 'text-success';
                                                    ?>
                                                    <span class="<?php echo $claseColor; ?>">
                                                        <?php echo date('d/m/Y', strtotime($limite)); ?>
                                                    </span>
                                                <?php else: ?>
                                                    <span class="text-muted">—</span>
                                                <?php endif; ?>
                                                </td>
                                                <td>
                                                <?php 
                                                    echo !empty($cliente['ultima_fecha_pago']) && $cliente['ultima_fecha_pago'] !== '-' ? 
                                                        date('d/m/Y', strtotime($cliente['ultima_fecha_pago'])) : 
                                                        ''; 
                                                ?>
                                                </td>
                                                <td>
                                                    <?php if ($cliente['ultimo_estado'] == 'pagado'): ?>
                                                        <?php if (
                                                            (isset($cliente['notas']) && (
                                                                strpos(strtolower($cliente['notas']), 'pago al contado') !== false || 
                                                                strpos(strtolower($cliente['notas']), 'contado') !== false
                                                            )) || 
                                                            $cliente['estado'] == 'contado'
                                                        ): ?>
                                                            <span class="badge bg-success">Pagado al contado</span>
                                                        <?php else: ?>
                                                            <span class="badge bg-success">Pagado</span>
                                                        <?php endif; ?>
                                                    <?php elseif ($cliente['ultimo_estado'] == 'pendiente'): ?>
                                                        <span class="badge bg-warning">Pendiente</span>
                                                    <?php elseif ($cliente['ultimo_estado'] == 'financiamiento' || $cliente['ultimo_estado'] == 'financiado'): ?>
                                                        <span class="badge bg-info">Financiamiento</span>
                                                        <?php if (isset($cliente['notas']) && strpos($cliente['notas'], 'Pago inicial') !== false): ?>
                                                            <small>(Con inicial)</small>
                                                        <?php endif; ?>
                                                    <?php elseif ($cliente['ultimo_estado'] == 'reservado'): ?>
                                                        <span class="badge bg-secondary">Reservado</span>
                                                        <?php if (isset($cliente['notas']) && strpos($cliente['notas'], 'Monto de reserva') !== false): ?>
                                                            <small>(Con monto de reserva)</small>
                                                        <?php endif; ?>
                                                    <?php elseif ($cliente['ultimo_estado'] == 'atrasado'): ?>
                                                        <span class="badge bg-danger">Atrasado</span>
                                                    <?php elseif ($cliente['ultimo_estado'] == 'sin_pagos'): ?>
                                                        <span class="badge bg-light text-dark">Sin pagos</span>
                                                    <?php else: ?>
                                                        <span class="badge bg-secondary"><?php echo ucfirst($cliente['ultimo_estado']); ?></span>
                                                    <?php endif; ?>
                                                </td>
                                                <td>S/. <?php echo formatearMonto($cliente['total_pagado'], 2); ?></td>
                                                <td>
        <div class="btn-group" role="group">
            <form method="POST" action="">
                <input type="hidden" name="dni_busqueda" value="<?php echo $cliente['dni']; ?>">
                <button type="submit" name="buscar_dni" class="btn btn-sm btn-primary me-1">
                    <i class="bi bi-search"></i> Ver
                </button>
            </form>
            <form method="POST" action="">
                <input type="hidden" name="cliente_dni" value="<?php echo $cliente['dni']; ?>">
                <input type="hidden" name="cliente_lote_id" value="<?php echo $cliente['id']; ?>">
                <input type="hidden" name="monto" value="<?php echo $cliente['cuota_mensual']; ?>">
                <input type="hidden" name="fecha_pago" value="<?php echo date('Y-m-d'); ?>">
                <input type="hidden" name="estado" value="pagado">
                <input type="hidden" name="notas" value="Pago rápido desde resumen">
                <button type="submit" name="registrar_pago" class="btn btn-sm btn-success">
                    <i class="bi bi-cash"></i> Pagar
                </button>
            </form>
            <!-- ✅ NUEVO BOTÓN EDITAR -->
        <button type="button" class="btn btn-sm btn-warning" 
            onclick="cargarUltimoPago(<?php echo $cliente['id']; ?>, '<?php echo addslashes($cliente['nombres'] . ' ' . $cliente['apellidos']); ?>')">
        <i class="bi bi-pencil"></i> Editar Pago
    </button>
        </div>
    </td>
                                            </tr>
                                        <?php 
                                            endif; 
                                        endforeach; 
                                        ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <div class="alert alert-warning">
                                No hay clientes registrados en el sistema.
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <!-- ✅ MODAL PARA EDITAR PAGO -->
    <div class="modal fade" id="modalEditarPago" tabindex="-1" aria-labelledby="modalEditarPagoLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-warning text-dark">
                    <h5 class="modal-title" id="modalEditarPagoLabel">
                        <i class="bi bi-pencil-square"></i> Editar Fecha de Pago
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST" action="" id="formEditarPago">
                    <div class="modal-body">
                        <input type="hidden" name="pago_id_editar" id="pago_id_editar">
                        
                        <div class="alert alert-info">
                            <strong>Cliente:</strong> <span id="info_cliente_pago"></span>
                        </div>
                        
                        <div class="mb-3">
                            <label for="edit_fecha_pago" class="form-label">
                                <i class="bi bi-calendar"></i> Nueva Fecha de Pago
                            </label>
                            <input type="date" class="form-control" id="edit_fecha_pago" name="edit_fecha_pago" required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="edit_monto_pago" class="form-label">
                                <i class="bi bi-cash"></i> Monto
                            </label>
                            <input type="text" inputmode="decimal" class="form-control" id="edit_monto_pago" name="edit_monto_pago" required>
                        </div>

                        <div id="div_notas_amort_info" class="mb-2" style="display:none;">
                            <label class="form-label text-muted small"><i class="bi bi-info-circle"></i> Resumen amortización (calculado automáticamente)</label>
                            <pre id="amort_preview" class="bg-light border rounded p-2 mb-0" style="font-size:.76rem;color:#555;white-space:pre-wrap;"></pre>
                        </div>

                        <div class="mb-3">
                            <label for="edit_notas_pago" class="form-label">
                                <i class="bi bi-chat-left-text"></i> Notas
                            </label>
                            <textarea class="form-control" id="edit_notas_pago" name="edit_notas" rows="3" placeholder="Observaciones del pago..."></textarea>
                            <div id="hint_notas_amort" class="form-text text-muted" style="display:none;">
                                Solo edita la nota adicional; el resumen de amortización se recalcula automáticamente.
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" name="guardar_edicion_pago" class="btn btn-warning">
                            <i class="bi bi-check-circle"></i> Guardar Cambios
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <!-- ✅ MODAL NOTA DE CRÉDITO -->
    <div class="modal fade" id="modalNotaCredito" tabindex="-1" aria-labelledby="modalNotaCreditoLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header bg-warning text-dark">
                    <h5 class="modal-title" id="modalNotaCreditoLabel">
                        <i class="bi bi-dash-circle-fill"></i> Emitir Nota de Crédito
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST" action="" id="formNotaCredito">
                    <div class="modal-body">
                        <input type="hidden" name="comprobante_id_nc" id="comprobante_id_nc">
                        <input type="hidden" name="monto_original_nc" id="monto_original_nc">
                        
                        <div class="alert alert-warning">
                            <strong><i class="bi bi-info-circle"></i> Nota de Crédito</strong><br>
                            Se emitirá una nota de crédito para el comprobante: <strong id="info_comprobante_nc"></strong>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="motivo_nc" class="form-label">
                                    <i class="bi bi-card-text"></i> <span class="text-danger">*</span> Motivo
                                </label>
                                <select class="form-select" id="motivo_nc" name="motivo_nc" required>
                                    <option value="">Seleccione...</option>
                                    <option value="01">01 - Anulación de la operación</option>
                                    <option value="02">02 - Anulación por error en el RUC</option>
                                    <option value="03">03 - Corrección por error en la descripción</option>
                                    <option value="04">04 - Descuento global</option>
                                    <option value="05">05 - Descuento por ítem</option>
                                    <option value="06">06 - Devolución total</option>
                                    <option value="07">07 - Devolución por ítem</option>
                                    <option value="08">08 - Bonificación</option>
                                    <option value="09">09 - Disminución en el valor</option>
                                    <option value="13">13 - Otros conceptos</option>
                                </select>
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label for="monto_nc" class="form-label">
                                    <i class="bi bi-cash"></i> <span class="text-danger">*</span> Monto
                                </label>
                                <input type="number" step="0.01" class="form-control" id="monto_nc" name="monto_nc" required>
                                <small class="text-muted">Monto original: S/. <span id="monto_ref_nc">0.00</span></small>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="descripcion_nc" class="form-label">
                                <i class="bi bi-text-paragraph"></i> Descripción/Sustento
                            </label>
                            <textarea class="form-control" id="descripcion_nc" name="descripcion_nc" rows="3" placeholder="Ingrese la razón detallada de la nota de crédito..." required></textarea>
                        </div>
                        
                        <div class="alert alert-info">
                            <small><strong>Importante:</strong> La nota de crédito disminuye la deuda del cliente. Asegúrese de ingresar correctamente el motivo y monto.</small>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" name="emitir_nota_credito" class="btn btn-warning">
                            <i class="bi bi-check-circle"></i> Emitir Nota de Crédito
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- ✅ MODAL NOTA DE DÉBITO -->
    <div class="modal fade" id="modalNotaDebito" tabindex="-1" aria-labelledby="modalNotaDebitoLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title" id="modalNotaDebitoLabel">
                        <i class="bi bi-plus-circle-fill"></i> Emitir Nota de Débito
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST" action="" id="formNotaDebito">
                    <div class="modal-body">
                        <input type="hidden" name="comprobante_id_nd" id="comprobante_id_nd">
                        <input type="hidden" name="monto_original_nd" id="monto_original_nd">
                        
                        <div class="alert alert-danger text-white">
                            <strong><i class="bi bi-info-circle"></i> Nota de Débito</strong><br>
                            Se emitirá una nota de débito para el comprobante: <strong id="info_comprobante_nd"></strong>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="motivo_nd" class="form-label">
                                    <i class="bi bi-card-text"></i> <span class="text-danger">*</span> Motivo
                                </label>
                                <select class="form-select" id="motivo_nd" name="motivo_nd" required>
                                    <option value="">Seleccione...</option>
                                    <option value="01">01 - Intereses por mora</option>
                                    <option value="02">02 - Aumento en el valor</option>
                                    <option value="03">03 - Penalidades/Otros conceptos</option>
                                </select>
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label for="monto_nd" class="form-label">
                                    <i class="bi bi-cash"></i> <span class="text-danger">*</span> Monto
                                </label>
                                <input type="number" step="0.01" class="form-control" id="monto_nd" name="monto_nd" required>
                                <small class="text-muted">Monto original: S/. <span id="monto_ref_nd">0.00</span></small>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="descripcion_nd" class="form-label">
                                <i class="bi bi-text-paragraph"></i> Descripción/Sustento
                            </label>
                            <textarea class="form-control" id="descripcion_nd" name="descripcion_nd" rows="3" placeholder="Ingrese la razón detallada de la nota de débito..." required></textarea>
                        </div>
                        
                        <div class="alert alert-warning">
                            <small><strong>Importante:</strong> La nota de débito aumenta la deuda del cliente. Asegúrese de ingresar correctamente el motivo y monto.</small>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" name="emitir_nota_debito" class="btn btn-danger">
                            <i class="bi bi-check-circle"></i> Emitir Nota de Débito
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <!-- ═══════════════════════════════════════════════════════
         MODAL CRONOGRAMA — Tabla + Gráfico
    ════════════════════════════════════════════════════════ -->
    <style>
    /* ── Cronograma gráfico ── */
    .crono-ring-wrap { position:relative; width:130px; height:130px; flex-shrink:0; }
    .crono-ring { width:130px; height:130px; border-radius:50%; background:conic-gradient(#27ae60 0% var(--pct-pag), #e74c3c var(--pct-pag) var(--pct-venc), #e0e0e0 var(--pct-venc) 100%); display:flex; align-items:center; justify-content:center; }
    .crono-ring::before { content:''; position:absolute; inset:18px; background:#fff; border-radius:50%; }
    .crono-ring-pct { position:absolute; inset:0; display:flex; align-items:center; justify-content:center; flex-direction:column; }
    .crono-ring-pct strong { font-size:1.6rem; font-weight:800; color:#2c3e50; line-height:1; }
    .crono-ring-pct small { font-size:.7rem; color:#888; }
    .crono-stats { display:flex; gap:10px; flex-wrap:wrap; }
    .crono-stat { background:#f8f9fa; border-radius:10px; padding:10px 16px; text-align:center; min-width:90px; }
    .crono-stat .cs-val { font-size:1.3rem; font-weight:700; line-height:1; }
    .crono-stat .cs-lbl { font-size:.7rem; color:#888; text-transform:uppercase; margin-top:3px; }
    .crono-grid { display:grid; grid-template-columns:repeat(auto-fill, minmax(110px, 1fr)); gap:8px; }
    .crono-card { border-radius:10px; padding:10px 8px; text-align:center; position:relative; transition:.15s; }
    .crono-card:hover { transform:translateY(-2px); box-shadow:0 4px 12px rgba(0,0,0,.15); }
    .crono-card .cc-num { font-size:.65rem; color:#fff; background:rgba(0,0,0,.2); border-radius:8px; padding:1px 6px; display:inline-block; margin-bottom:4px; }
    .crono-card .cc-mes { font-size:.78rem; font-weight:700; color:#fff; line-height:1.2; }
    .crono-card .cc-fecha { font-size:.65rem; color:rgba(255,255,255,.8); margin-top:2px; }
    .crono-card .cc-monto { font-size:.82rem; font-weight:700; color:#fff; margin-top:5px; }
    .crono-card .cc-icon { font-size:1.1rem; margin-top:4px; }
    .cc-pagado   { background:linear-gradient(135deg,#27ae60,#2ecc71); }
    .cc-vencido  { background:linear-gradient(135deg,#c0392b,#e74c3c); }
    .cc-proximo  { background:linear-gradient(135deg,#e67e22,#f39c12); }
    .cc-pendiente{ background:linear-gradient(135deg,#7f8c8d,#95a5a6); }
    .crono-legend { display:flex; gap:12px; flex-wrap:wrap; font-size:.78rem; }
    .cl-dot { width:10px; height:10px; border-radius:50%; display:inline-block; margin-right:4px; }
    @media print {
        body > *:not(#cronogramaPrintArea) { display:none !important; }
        #cronogramaPrintArea { display:block !important; }
    }
    </style>

    <div class="modal fade" id="cronogramaModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header text-white" style="background:linear-gradient(135deg,#2c3e50 0%,#e91e8c 100%);">
                    <h5 class="modal-title"><i class="bi bi-calendar3 me-2"></i>Cronograma de Pagos</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-0">
                    <!-- Tabs -->
                    <ul class="nav nav-tabs px-3 pt-2 border-0 bg-light" id="cronogramaTabs" role="tablist">
                        <li class="nav-item">
                            <button class="nav-link active" id="tab-tabla-btn" data-bs-toggle="tab" data-bs-target="#crono-tab-tabla" role="tab">
                                <i class="bi bi-table"></i> Tabla
                            </button>
                        </li>
                        <li class="nav-item">
                            <button class="nav-link" id="tab-grafico-btn" data-bs-toggle="tab" data-bs-target="#crono-tab-grafico" role="tab">
                                <i class="bi bi-bar-chart-line"></i> Gráfico
                            </button>
                        </li>
                    </ul>
                    <div class="tab-content">
                        <!-- TAB TABLA -->
                        <div class="tab-pane fade show active p-3" id="crono-tab-tabla" role="tabpanel">
                            <div class="text-center mb-3" id="cronogramaTitulo"></div>
                            <div class="table-responsive">
                                <table class="table table-striped table-hover table-sm" id="tablaCronograma">
                                    <thead class="table-dark">
                                        <tr>
                                            <th>#</th>
                                            <th>Mes</th>
                                            <th>Fecha Venc.</th>
                                            <th>Monto</th>
                                            <th>Estado</th>
                                        </tr>
                                    </thead>
                                    <tbody id="cronogramaCuerpo"></tbody>
                                </table>
                            </div>
                        </div>
                        <!-- TAB GRÁFICO -->
                        <div class="tab-pane fade p-3" id="crono-tab-grafico" role="tabpanel">
                            <div id="cronogramaGraficoWrap">
                                <div class="text-center py-5 text-muted">
                                    <i class="bi bi-bar-chart-line" style="font-size:2.5rem;"></i>
                                    <p class="mt-2">Abre el cronograma para ver el gráfico</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-primary btn-sm" onclick="imprimirCronograma()">
                        <i class="bi bi-printer"></i> Imprimir
                    </button>
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cerrar</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.datatables.net/1.11.5/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.11.5/js/dataTables.bootstrap5.min.js"></script>
    <link rel="stylesheet" href="https://cdn.datatables.net/1.11.5/css/dataTables.bootstrap5.min.css">

    <script>
    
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

    document.addEventListener('DOMContentLoaded', function() {
        // Comprobar si hay un parámetro cliente_dni en la URL
        const urlParams = new URLSearchParams(window.location.search);
        if (urlParams.get('cliente_dni')) {
            // Si hay un cliente_dni, activar la pestaña de registro
            document.getElementById('registro-tab').click();
        } else if (urlParams.get('tab') === 'registro') {
            document.getElementById('registro-tab').click();
        } else if (urlParams.get('tab') === 'resumen') {
            document.getElementById('resumen-tab').click();
        }
        
        // Si hay un parámetro success, mostrar mensaje
        if (urlParams.get('success') === 'true') {
            // Crear un mensaje de éxito
            const alertDiv = document.createElement('div');
            alertDiv.className = 'alert alert-success alert-dismissible fade show';
            alertDiv.role = 'alert';
            alertDiv.innerHTML = `
                <strong>¡Éxito!</strong> La operación se completó correctamente.
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            `;
            
            // Insertarlo al inicio del contenedor principal
            const mainContainer = document.querySelector('.container');
            if (mainContainer) {
                mainContainer.insertBefore(alertDiv, mainContainer.firstChild);
                
                // Desaparecer automáticamente después de 5 segundos
                setTimeout(() => {
                    const bsAlert = new bootstrap.Alert(alertDiv);
                    bsAlert.close();
                }, 5000);
            }
        }
        
        // Configurar DataTable para la tabla de clientes si existe
        // IMPORTANTE: Asegurarse de que DataTable se inicialice solo una vez
        setTimeout(function() {
    if (document.getElementById('tablaClientes')) {
        if ($.fn.DataTable.isDataTable('#tablaClientes')) {
            $('#tablaClientes').DataTable().destroy();
        }

        $('#tablaClientes').DataTable({
            "language": {
                "url": "//cdn.datatables.net/plug-ins/1.10.21/i18n/Spanish.json"
            },
            "responsive": true,
            "order": [[0, 'asc']],
            "paging": true,
            "searching": true,
            "retrieve": true,
            "destroy": true
        });
    }
}, 300);

        // Si se acaba de registrar un pago, mostrar alerta
        if (document.querySelector('.alert-success')) {
            // Scroll a la sección de historial
            const tablaElement = document.querySelector('.table');
            if (tablaElement) {
                tablaElement.scrollIntoView({ behavior: 'smooth' });
            }
        }
        
        // Inicializar el selector de estado para mostrar/ocultar campos
        const estadoSelect = document.getElementById("estado");
        if (estadoSelect) {
            mostrarCamposAdicionales();
            // Asegurarse de que la función se llame cuando cambie el estado
            // Eliminar cualquier event listener previo para evitar duplicados
            estadoSelect.removeEventListener('change', mostrarCamposAdicionales);
        // Auto-format amount inputs
        ['monto','pago_inicial','monto_reserva','edit_monto_pago','monto_nc','monto_nd'].forEach(function(id){
            initFmtInput(document.getElementById(id));
        });

            estadoSelect.addEventListener('change', mostrarCamposAdicionales);
        // Strip thousand-separators from formatted inputs before form submit
        document.querySelectorAll('form').forEach(function(form){
            form.addEventListener('submit', function(){
                form.querySelectorAll('input[inputmode="decimal"]').forEach(function(inp){
                    inp.value = inp.value.replace(/,/g, '');
                });
            }, {capture: true});
        });
        }
        
        // Inicializar calculadoras en tiempo real
        actualizarCalculosEnTiempoReal();
        
        // Si ya hay un cliente cargado y tiene cuota mensual, mostrarla
        const montoInput = document.getElementById("monto");
        const cuotaActual = <?php echo isset($clienteEncontrado['cuota_mensual']) ? $clienteEncontrado['cuota_mensual'] : 0; ?>;
        
        if (montoInput && cuotaActual > 0) {
            montoInput.value = fmtMiles(cuotaActual);
            
            const helperText = document.getElementById('helper-cuota');
            if (helperText) {
                helperText.textContent = `Cuota mensual establecida: S/. ${fmtMiles(cuotaActual)}`;
            }
        }
        
        // Event listeners para efectos visuales en el campo de cuota
        if (montoInput) {
            const labelMonto = document.getElementById("label-monto");
            const hintEditable = document.getElementById("hint-editable");
            
            // Cuando el campo tiene focus y hay referencia
            montoInput.addEventListener('focus', function() {
                if (this.classList.contains("referencia-automatica")) {
                    if (labelMonto) labelMonto.classList.add("tiene-sugerencia");
                    if (hintEditable) hintEditable.style.display = "inline";
                    
                    const helperText = document.getElementById('helper-cuota');
                    if (helperText) {
                        helperText.classList.add("destacado");
                        helperText.textContent = "✏️ Puedes editar este valor o mantener la sugerencia";
                    }
                }
            });
            
            // Cuando pierde el focus
            montoInput.addEventListener('blur', function() {
                if (labelMonto) labelMonto.classList.remove("tiene-sugerencia");
                if (hintEditable) hintEditable.style.display = "none";
                
                const helperText = document.getElementById('helper-cuota');
                if (helperText) {
                    helperText.classList.remove("destacado");
                }
            });
            
            // Cuando el usuario empieza a escribir
            montoInput.addEventListener('input', function() {
                if (this.value && this.value.length > 0) {
                    const helperText = document.getElementById('helper-cuota');
                    if (helperText) {
                        helperText.textContent = `💰 Cuota establecida: S/. ${fmtMiles(parseMiles(this.value))}`;
                        helperText.style.color = "#28a745";
                    }
                }
            });
        }
        
        // ✅ NUEVO: Event listener para selector de tipo de operación de BOLETA
        const tipoOperacionBoleta = document.getElementById('tipo_operacion_boleta');
        if (tipoOperacionBoleta) {
            tipoOperacionBoleta.addEventListener('change', recalcularTotalesBoleta);
            console.log('✅ Event listener para tipo_operacion_boleta agregado');
        }
        
        // ✅ NUEVO: Event listener para tipo de exoneración de BOLETA
        const tipoExoneracionBoleta = document.getElementById('tipo_exoneracion_boleta');
        if (tipoExoneracionBoleta) {
            tipoExoneracionBoleta.addEventListener('change', recalcularTotalesBoleta);
            console.log('✅ Event listener para tipo_exoneracion_boleta agregado');
        }
        
        // Event listeners para el menú móvil
        const botonMenu = document.getElementById('boton_menu');
        const navPrincipal = document.getElementById('nav_principal');
        const overlay = document.querySelector('.discreto_overlay');

        // Verificar que los elementos existen
        if (botonMenu && navPrincipal) {
            // Función para toggle del menú
            function toggleMenu() {
                botonMenu.classList.toggle('activo');
                navPrincipal.classList.toggle('menu_visible');
                if (overlay) {
                    overlay.classList.toggle('visible');
                }
                document.body.classList.toggle('menu_abierto');
            }

            // Función para cerrar menú
            function cerrarMenu() {
                botonMenu.classList.remove('activo');
                navPrincipal.classList.remove('menu_visible');
                if (overlay) {
                    overlay.classList.remove('visible');
                }
                document.body.classList.remove('menu_abierto');
            }

            // Event listener para el botón
            botonMenu.addEventListener('click', function(e) {
                e.preventDefault();
                e.stopPropagation();
                toggleMenu();
            });

            // Event listener para el overlay
            if (overlay) {
                overlay.addEventListener('click', cerrarMenu);
            }

            // Cerrar menú al hacer clic en enlaces (solo en móvil)
            const enlaces = document.querySelectorAll('.encantador_enlace');
            enlaces.forEach(enlace => {
                enlace.addEventListener('click', function() {
                    if (window.innerWidth <= 900) {
                        setTimeout(cerrarMenu, 100); // Pequeño delay para mejor UX
                    }
                });
            });

            // Cerrar menú al cambiar tamaño de ventana
            window.addEventListener('resize', function() {
                if (window.innerWidth > 900) {
                    cerrarMenu();
                }
            });
        }
        
        // Inicializar visibilidad de campos de facturación/boleta
        toggleDatosFacturacion();
        
        console.log('✅ Inicialización completa del sistema');
    });

    // NUEVA FUNCIÓN MEJORADA: Mostrar cuota calculada como referencia transparente
    // NUEVA FUNCIÓN MEJORADA: Mostrar cuota calculada como referencia transparente
    function mostrarCamposAdicionales() {
        const estadoSelect = document.getElementById("estado");
        const campoInicial = document.getElementById("campo-inicial");
        const campoReserva = document.getElementById("campo-reserva");
        const campoCuotas = document.getElementById("campo-cuotas");
        const campoInteres = document.getElementById("campo-interes");
        const montoInput = document.getElementById("monto");

        // VALIDACIÓN CRÍTICA: Si no existe el elemento, salir silenciosamente
        if (!estadoSelect) {
            console.log('⚠️ Elemento #estado no encontrado - función ejecutada antes de cargar el formulario');
            return;
        }

        const estado = estadoSelect.value;

        // Reset del flag cuando se cambia de estado
        usuarioEditoCuotaManualmente = false;

        const amortCard = document.getElementById("amort-restante-card");

        // Ocultar todos los campos adicionales si existen
        if (campoInicial)  campoInicial.style.display  = "none";
        if (campoReserva)  campoReserva.style.display  = "none";
        if (campoCuotas)   campoCuotas.style.display   = "none";
        if (campoInteres)  campoInteres.style.display   = "none";
        if (amortCard)     amortCard.style.display      = "none";
        
        // Limpiar estilos de referencia previos
        if (montoInput) {
            montoInput.style.color = "#000";
            montoInput.style.fontStyle = "normal";
            montoInput.classList.remove("referencia-automatica");
        }
        
        if (estado === "amortizacion") {
            const precioLote      = <?php echo isset($clienteEncontrado['precio_lote'])  ? $clienteEncontrado['precio_lote']  : 0; ?>;
            const totalPagadoAct  = <?php echo isset($clienteEncontrado['total_pagado']) ? $clienteEncontrado['total_pagado'] : 0; ?>;
            const saldoRestante   = Math.max(0, precioLote - totalPagadoAct);
            if (amortCard) {
                document.getElementById('amort-restante-valor').textContent =
                    'S/ ' + saldoRestante.toLocaleString('es-PE', {minimumFractionDigits:2, maximumFractionDigits:2});
                amortCard.style.display = "block";
            }
            if (montoInput) {
                montoInput.value = '';
                montoInput.placeholder = `Monto a abonar (saldo: S/ ${saldoRestante.toLocaleString('es-PE',{minimumFractionDigits:2})})`;
            }

        } else if (estado === "financiado") {
            if (campoInicial)  campoInicial.style.display  = "block";
            if (campoCuotas)   campoCuotas.style.display   = "block";
            if (campoInteres)  campoInteres.style.display  = "block";

            const totalPagadoActual = <?php echo isset($clienteEncontrado['total_pagado']) ? $clienteEncontrado['total_pagado'] : 0; ?>;

            if (totalPagadoActual > 0) {
                const helperText = document.getElementById('helper-cuota');
                if (helperText) {
                    helperText.innerHTML = `💡 <strong>Pagos previos (reserva): S/. ${fmtMiles(totalPagadoActual)}</strong><br>Se considerarán automáticamente en el cálculo de cuotas`;
                    helperText.style.color = "#17a2b8";
                }
            }

            calcularCuotaFinanciamiento();
            
        } else if (estado === "reservado") {
            if (campoReserva) campoReserva.style.display = "block";
            if (montoInput) {
                montoInput.value = "";
                montoInput.placeholder = "Ingrese monto de reserva";
            }
            
        } else if (estado === "contado") {
            const precioLote = <?php echo isset($clienteEncontrado['precio_lote']) ? $clienteEncontrado['precio_lote'] : 0; ?>;
            const totalPagadoAnterior = <?php echo isset($clienteEncontrado['total_pagado']) ? $clienteEncontrado['total_pagado'] : 0; ?>;
            
            if (montoInput && precioLote > 0) {
                const montoRestanteContado = precioLote - totalPagadoAnterior;
                
                if (montoRestanteContado > 0) {
                    montoInput.value = "";
                    montoInput.placeholder = `Falta por pagar: S/. ${fmtMiles(montoRestanteContado)}`;
                    montoInput.style.color = "#999";
                    montoInput.style.fontStyle = "italic";
                    montoInput.classList.add("referencia-automatica");
                    
                    montoInput.onfocus = function() {
                        if (this.classList.contains("referencia-automatica")) {
                            this.value = fmtMiles(montoRestanteContado);
                            this.style.color = "#000";
                            this.style.fontStyle = "normal";
                            this.classList.remove("referencia-automatica");
                            this.select();
                        }
                    };
                } else {
                    montoInput.value = "";
                    montoInput.placeholder = "Lote ya pagado completamente";
                    montoInput.style.color = "#28a745";
                }
            }
            
        } else if (estado === "pagado") {
            const cuotaMensual = <?php echo isset($clienteEncontrado['cuota_mensual']) ? $clienteEncontrado['cuota_mensual'] : 0; ?>;
            if (montoInput && cuotaMensual > 0) {
                montoInput.value = "";
                montoInput.placeholder = `Cuota habitual: S/. ${fmtMiles(cuotaMensual)}`;
                montoInput.style.color = "#999";
                montoInput.style.fontStyle = "italic";
                montoInput.classList.add("referencia-automatica");
                
                montoInput.onfocus = function() {
                    if (this.classList.contains("referencia-automatica")) {
                        this.value = fmtMiles(cuotaMensual);
                        this.style.color = "#000";
                        this.style.fontStyle = "normal";
                        this.classList.remove("referencia-automatica");
                        this.select();
                        usuarioEditoCuotaManualmente = false;
                    }
                };
            }
            
        } else if (estado === "ajuste_cuota") {
            const cuotaActual = <?php echo isset($clienteEncontrado['cuota_mensual']) ? $clienteEncontrado['cuota_mensual'] : 0; ?>;
            if (montoInput) {
                montoInput.value = "";
                montoInput.placeholder = `Cuota actual: S/. ${fmtMiles(cuotaActual)}`;
                
                const helperText = document.getElementById('helper-cuota');
                if (helperText) {
                    helperText.textContent = `Ingrese la nueva cuota mensual (actual: S/. ${fmtMiles(cuotaActual)})`;
                }
            }
        }
    }

    function togglePagoInicialReserva() {
        const estado = document.getElementById('estado');
        const divPagoInicial = document.getElementById('div_pago_inicial');
        const divMontoReserva = document.getElementById('div_monto_reserva');
        const numeroCuotas = document.getElementById('numero_cuotas');
        
        // VALIDACIÓN: Si algún elemento no existe, salir
        if (!estado || !divPagoInicial || !divMontoReserva || !numeroCuotas) {
            console.log('⚠️ Elementos no encontrados en togglePagoInicialReserva');
            return;
        }
        
        // Ocultar todos primero
        divPagoInicial.style.display = 'none';
        divMontoReserva.style.display = 'none';
        
        // Mostrar según el estado seleccionado
        if (estado.value === 'financiado') {
            divPagoInicial.style.display = 'block';
            numeroCuotas.disabled = false;
        } else if (estado.value === 'reservado') {
            divMontoReserva.style.display = 'block';
            numeroCuotas.disabled = true;
        } else {
            numeroCuotas.disabled = (estado.value !== 'financiado');
        }
    }

    // MODIFICAR EL document.addEventListener para que solo ejecute si el formulario existe
    document.addEventListener('DOMContentLoaded', function() {
        // Verificar si estamos en la página con el formulario de pago
        const estadoSelect = document.getElementById("estado");
        
        if (estadoSelect) {
            // Solo ejecutar estas funciones si el formulario existe
            mostrarCamposAdicionales();
            actualizarCalculosEnTiempoReal();
            
            estadoSelect.addEventListener('change', mostrarCamposAdicionales);
        // Strip thousand-separators from formatted inputs before form submit
        document.querySelectorAll('form').forEach(function(form){
            form.addEventListener('submit', function(){
                form.querySelectorAll('input[inputmode="decimal"]').forEach(function(inp){
                    inp.value = inp.value.replace(/,/g, '');
                });
            }, {capture: true});
        });
        }
        
        // El resto del código que SÍ debe ejecutarse siempre
        const botonMenu = document.getElementById('boton_menu');
        const navPrincipal = document.getElementById('nav_principal');
        const overlay = document.querySelector('.discreto_overlay');

        if (botonMenu && navPrincipal) {
            function toggleMenu() {
                botonMenu.classList.toggle('activo');
                navPrincipal.classList.toggle('menu_visible');
                if (overlay) {
                    overlay.classList.toggle('visible');
                }
                document.body.classList.toggle('menu_abierto');
            }

            function cerrarMenu() {
                botonMenu.classList.remove('activo');
                navPrincipal.classList.remove('menu_visible');
                if (overlay) {
                    overlay.classList.remove('visible');
                }
                document.body.classList.remove('menu_abierto');
            }

            botonMenu.addEventListener('click', function(e) {
                e.preventDefault();
                e.stopPropagation();
                toggleMenu();
            });

            if (overlay) {
                overlay.addEventListener('click', cerrarMenu);
            }

            const enlaces = document.querySelectorAll('.encantador_enlace');
            enlaces.forEach(enlace => {
                enlace.addEventListener('click', function() {
                    if (window.innerWidth <= 900) {
                        setTimeout(cerrarMenu, 100);
                    }
                });
            });

            window.addEventListener('resize', function() {
                if (window.innerWidth > 900) {
                    cerrarMenu();
                }
            });
        }
        
        });
    // Asegurar que las funciones se ejecuten al cargar la página
    document.addEventListener('DOMContentLoaded', function() {
        // Inicializar calculadoras en tiempo real
        actualizarCalculosEnTiempoReal();
        
        // Configurar event listeners
        const estadoSelect = document.getElementById("estado");
        if (estadoSelect) {
            mostrarCamposAdicionales();
            estadoSelect.addEventListener('change', mostrarCamposAdicionales);
        // Strip thousand-separators from formatted inputs before form submit
        document.querySelectorAll('form').forEach(function(form){
            form.addEventListener('submit', function(){
                form.querySelectorAll('input[inputmode="decimal"]').forEach(function(inp){
                    inp.value = inp.value.replace(/,/g, '');
                });
            }, {capture: true});
        });
        }
    });
    // NUEVA FUNCIÓN: Mostrar cuota calculada como referencia transparente
    function mostrarCuotaComoReferencia() {
        const precioLote = <?php echo isset($clienteEncontrado['precio_lote']) ? $clienteEncontrado['precio_lote'] : 0; ?>;
        const pagoInicialInput = document.getElementById("pago_inicial");
        const numeroCuotasSelect = document.getElementById("numero_cuotas_financiamiento");
        const montoInput = document.getElementById("monto");
        
        if (precioLote > 0 && numeroCuotasSelect && montoInput) {
            const numeroCuotas = parseInt(numeroCuotasSelect.value) || 12;
            const pagoInicial = parseMiles(pagoInicialInput?.value);
            const montoRestante = precioLote - pagoInicial;
            const cuotaCalculada = Math.round((montoRestante / numeroCuotas) * 100) / 100;
            
            // CLAVE: Mostrar como placeholder/referencia, NO como valor fijo
            montoInput.value = "";
            montoInput.placeholder = `Sugerida: S/. ${fmtMiles(cuotaCalculada)}`;
            montoInput.style.color = "#999";
            montoInput.style.fontStyle = "italic";
            montoInput.classList.add("referencia-automatica");
            
            // Actualizar helper text
            const helperText = document.getElementById('helper-cuota');
            if (helperText) {
                helperText.textContent = `Cuota calculada: S/. ${fmtMiles(cuotaCalculada)} (${numeroCuotas} cuotas). Ingrese la cuota que desea establecer.`;
            }
            
            // Cuando el usuario haga click en el campo
            montoInput.onfocus = function() {
                if (this.classList.contains("referencia-automatica")) {
                    // Poner el valor calculado PERO seleccionado para que pueda editarlo fácilmente
                    this.value = fmtMiles(cuotaCalculada);
                    this.style.color = "#000";
                    this.style.fontStyle = "normal";
                    this.classList.remove("referencia-automatica");
                    this.select(); // ¡IMPORTANTE! Selecciona todo el texto para fácil edición
                }
            };
            
            // Si el usuario empieza a escribir directamente
            montoInput.oninput = function() {
                if (this.classList.contains("referencia-automatica")) {
                    this.style.color = "#000";
                    this.style.fontStyle = "normal";
                    this.classList.remove("referencia-automatica");
                }
            };
        }
    }

    // Variable para rastrear si el usuario ya editó manualmente la cuota
    let usuarioEditoCuotaManualmente = false;

    // Event listeners para recalcular la referencia SOLO si el usuario NO ha editado manualmente
    document.addEventListener('DOMContentLoaded', function() {
        const pagoInicialInput = document.getElementById("pago_inicial");
        const numeroCuotasSelect = document.getElementById("numero_cuotas_financiamiento");
        const montoInput = document.getElementById("monto");
        
        // Detectar cuando el usuario edita manualmente el campo de cuota
        if (montoInput) {
            // Cuando el usuario escriba algo manualmente
            montoInput.addEventListener('input', function() {
                // Si ya no tiene la clase de referencia, significa que el usuario está editando
                if (!this.classList.contains("referencia-automatica")) {
                    usuarioEditoCuotaManualmente = true;
                    console.log("Usuario editó cuota manualmente. No se recalculará automáticamente.");
                    
                    // 🎯 Mostrar indicador visual de que está usando cuota manual
                    const helperText = document.getElementById('helper-cuota');
                    if (helperText && this.value) {
                        helperText.innerHTML = `🔒 <strong>Cuota manual: S/. ${this.value}</strong> - No se recalculará automáticamente`;
                        helperText.style.color = "#28a745";
                        helperText.style.fontWeight = "600";
                    }
                }
            });
            
            // Cuando el usuario hace focus y modifica
            montoInput.addEventListener('focus', function() {
                if (this.classList.contains("referencia-automatica")) {
                    // Aún no editó manualmente, es solo la primera vez que hace click
                    usuarioEditoCuotaManualmente = false;
                }
            });
            
            // Detectar cambios después del focus
            let valorAnterior = "";
            montoInput.addEventListener('focus', function() {
                valorAnterior = this.value;
            });
            
            montoInput.addEventListener('blur', function() {
                // Si el valor cambió después del blur, es edición manual
                if (this.value !== valorAnterior && this.value !== "") {
                    usuarioEditoCuotaManualmente = true;
                    console.log("Usuario cambió la cuota de", valorAnterior, "a", this.value);
                }
            });
        }
        
        if (pagoInicialInput) {
            pagoInicialInput.addEventListener('input', function() {
                // ⚠️ CLAVE: Solo recalcular si el usuario NO ha editado manualmente la cuota
                const estado = document.getElementById("estado").value;
                if (estado === "financiado" && !usuarioEditoCuotaManualmente) {
                    console.log("Recalculando por cambio en pago inicial - usuario no editó manualmente");
                    calcularCuotaFinanciamiento();
                } else if (usuarioEditoCuotaManualmente) {
                    console.log("NO recalculando - usuario ya editó la cuota manualmente");
                }
            });
        }
        
        if (numeroCuotasSelect) {
            numeroCuotasSelect.addEventListener('change', function() {
                // ⚠️ CLAVE: Solo recalcular si el usuario NO ha editado manualmente la cuota
                const estado = document.getElementById("estado").value;
                if (estado === "financiado" && !usuarioEditoCuotaManualmente) {
                    console.log("Recalculando por cambio en número de cuotas - usuario no editó manualmente");
                    calcularCuotaFinanciamiento();
                } else if (usuarioEditoCuotaManualmente) {
                    console.log("NO recalculando - usuario ya editó la cuota manualmente");
                }
            });
        }
        
        // Inicializar cuando se carga la página
        const estadoSelect = document.getElementById("estado");
        if (estadoSelect) {
            mostrarCamposAdicionales();
            estadoSelect.addEventListener('change', mostrarCamposAdicionales);
        // Strip thousand-separators from formatted inputs before form submit
        document.querySelectorAll('form').forEach(function(form){
            form.addEventListener('submit', function(){
                form.querySelectorAll('input[inputmode="decimal"]').forEach(function(inp){
                    inp.value = inp.value.replace(/,/g, '');
                });
            }, {capture: true});
        });
        }
        
        // Limpiar referencias cuando el formulario se envía para asegurar que se envíe el valor real
        const form = document.querySelector('form');
        if (form) {
            form.addEventListener('submit', function() {
                const montoInput = document.getElementById("monto");
                if (montoInput && montoInput.classList.contains("referencia-automatica")) {
                    // Si aún tiene la clase de referencia, significa que el usuario no editó
                    // En este caso, podemos usar el valor sugerido o dejarlo vacío según tu preferencia
                    montoInput.value = ""; // O puedes poner el valor sugerido si prefieres
                }
            });
        }
    });

    // Función auxiliar para limpiar referencias visuales
    function limpiarReferenciasVisuales() {
        const montoInput = document.getElementById("monto");
        if (montoInput && montoInput.classList.contains("referencia-automatica")) {
            montoInput.style.color = "#000";
            montoInput.style.fontStyle = "normal";
            montoInput.classList.remove("referencia-automatica");
        }
    }

    // NUEVA FUNCIÓN: Calcular cuota automáticamente (con interés)
    function calcularCuotaFinanciamiento() {
        const precioLote         = <?php echo isset($clienteEncontrado['precio_lote'])  ? $clienteEncontrado['precio_lote']  : 0; ?>;
        const totalPagadoPrev    = <?php echo isset($clienteEncontrado['total_pagado']) ? $clienteEncontrado['total_pagado'] : 0; ?>;
        const pagoInicialInput   = document.getElementById("pago_inicial");
        const numeroCuotasSelect = document.getElementById("numero_cuotas_financiamiento");
        const montoInput         = document.getElementById("monto");
        const helperText         = document.getElementById('helper-cuota');

        if (!numeroCuotasSelect || !montoInput) return;

        const numeroCuotas     = parseInt(numeroCuotasSelect.value) || 12;
        const pagoInicialNuevo = parseMiles(pagoInicialInput ? pagoInicialInput.value : '0');
        const pagoInicialTotal = pagoInicialNuevo + totalPagadoPrev;
        const montoRestante    = Math.max(0, precioLote - pagoInicialTotal);

        if (montoRestante <= 0) {
            montoInput.value       = '';
            montoInput.placeholder = 'Lote ya pagado completamente';
            if (helperText) helperText.textContent = '✅ Lote completamente pagado';
            return;
        }

        const cuotaCalculada = Math.round((montoRestante / numeroCuotas) * 100) / 100;

        montoInput.value       = '';
        montoInput.placeholder = 'Sugerida: S/. ' + fmtMiles(cuotaCalculada);
        montoInput.classList.add('referencia-automatica');

        if (helperText) {
            let txt = '💰 Cuota sugerida: S/. ' + fmtMiles(cuotaCalculada)
                    + ' (' + numeroCuotas + ' cuotas)';
            if (totalPagadoPrev > 0)
                txt += ' | Reserva previa: S/. ' + fmtMiles(totalPagadoPrev);
            if (pagoInicialNuevo > 0)
                txt += ' | Inicial: S/. ' + fmtMiles(pagoInicialNuevo);
            txt += ' | Por financiar: S/. ' + fmtMiles(montoRestante);
            helperText.innerHTML = txt;
            helperText.style.color = '#17a2b8';
        }

        montoInput.onfocus = function () {
            if (this.classList.contains('referencia-automatica')) {
                this.value = fmtMiles(cuotaCalculada);
                this.style.color     = '#000';
                this.style.fontStyle = 'normal';
                this.classList.remove('referencia-automatica');
                this.select();
            }
        };
    }

    // Alias for backward-compat calls
    function calcularCuotaAutomatica() { calcularCuotaFinanciamiento(); }

    // Event listeners para recalcular cuando cambien los valores
    document.addEventListener('DOMContentLoaded', function() {
        const pagoInicialInput = document.getElementById("pago_inicial");
        const numeroCuotasSelect = document.getElementById("numero_cuotas_financiamiento");
        
        if (pagoInicialInput) {
            pagoInicialInput.addEventListener('input', calcularCuotaAutomatica);
        }
        
        if (numeroCuotasSelect) {
            numeroCuotasSelect.addEventListener('change', calcularCuotaAutomatica);
        }
    });

        // Función que se ejecuta al cargar la página
        document.addEventListener('DOMContentLoaded', function() {
            // Comprobar si hay un parámetro cliente_dni en la URL
            const urlParams = new URLSearchParams(window.location.search);
            if (urlParams.get('cliente_dni')) {
                // Si hay un cliente_dni, activar la pestaña de registro
                document.getElementById('registro-tab').click();
            } else if (urlParams.get('tab') === 'registro') {
                document.getElementById('registro-tab').click();
            } else if (urlParams.get('tab') === 'resumen') {
                document.getElementById('resumen-tab').click();
            }
            
            // Si hay un parámetro success, mostrar mensaje
            if (urlParams.get('success') === 'true') {
                // Crear un mensaje de éxito
                const alertDiv = document.createElement('div');
                alertDiv.className = 'alert alert-success alert-dismissible fade show';
                alertDiv.role = 'alert';
                alertDiv.innerHTML = `
                    <strong>¡Éxito!</strong> La operación se completó correctamente.
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                `;
                
                // Insertarlo al inicio del contenedor principal
                const mainContainer = document.querySelector('.container');
                if (mainContainer) {
                    mainContainer.insertBefore(alertDiv, mainContainer.firstChild);
                    
                    // Desaparecer automáticamente después de 5 segundos
                    setTimeout(() => {
                        const bsAlert = new bootstrap.Alert(alertDiv);
                        bsAlert.close();
                    }, 5000);
                }
            }
            
            // Inicializar el selector de estado para mostrar/ocultar campos
            const estadoSelect = document.getElementById("estado");
            if (estadoSelect) {
                mostrarCamposAdicionales();
                // Asegurarse de que la función se llame cuando cambie el estado
                estadoSelect.addEventListener('change', mostrarCamposAdicionales);
        // Strip thousand-separators from formatted inputs before form submit
        document.querySelectorAll('form').forEach(function(form){
            form.addEventListener('submit', function(){
                form.querySelectorAll('input[inputmode="decimal"]').forEach(function(inp){
                    inp.value = inp.value.replace(/,/g, '');
                });
            }, {capture: true});
        });
            }
        });

        // Función para registrar una cobranza
    function registrarCobranza() {
        // Obtener los datos del formulario de cobranza
        const montoCobrado = document.getElementById('monto_cobrado').value;
        const fechaCobro = document.getElementById('fecha_cobro').value;
        const clienteDni = document.getElementById('cliente_dni').value;
        
        // Validar datos
        if (!montoCobrado || parseFloat(montoCobrado) <= 0) {
            alert('Por favor, ingresa un monto válido para la cobranza');
            return false;
        }
        
        if (!fechaCobro) {
            alert('Por favor, selecciona una fecha de cobro');
            return false;
        }
        
        // IMPORTANTE: Añadir un indicador para evitar envíos múltiples
        if (window.submittingForm) {
            console.log('Formulario ya está siendo enviado, evitando duplicación');
            return false;
        }
        
        window.submittingForm = true;
        
        // Aquí puedes enviar los datos al servidor mediante AJAX o permitir que el formulario se envíe
        // Ejemplo con AJAX:
        fetch('registrar_cobranza.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: new URLSearchParams({
                cliente_dni: clienteDni,
                monto: montoCobrado,
                fecha: fechaCobro
            })
        })
        .then(response => {
            if (!response.ok) {
                throw new Error('Error en la respuesta del servidor');
            }
            return response.json();
        })
        .then(data => {
            window.submittingForm = false; // Resetear el indicador
            
            if (data.success) {
                alert('Cobranza registrada correctamente');
                
                // Actualizar el estado del cliente a "pagado" si corresponde
                if (data.pagado_completo) {
                    document.getElementById('estado').value = "pagado";
                }
                
                // Actualizar la vista o redirigir según sea necesario
                if (data.redirect) {
                    window.location.href = data.redirect;
                } else {
                    // Actualizar la tabla de cobranzas si existe
                    actualizarTablaCobranzas(data.cobranzas);
                }
            } else {
                throw new Error(data.error || 'Error al registrar la cobranza');
            }
        })
        .catch(error => {
            window.submittingForm = false; // Resetear el indicador en caso de error
            console.error('Error:', error);
            alert('No se pudo registrar la cobranza: ' + error.message);
        });
        
        return false; // Evitar que el formulario se envíe normalmente
    }

        // Función para actualizar la tabla de cobranzas con nuevos datos
        function actualizarTablaCobranzas(cobranzas) {
        const tablaCobranzas = document.getElementById('tablaCobranzas');
        if (!tablaCobranzas) return;
        
        const tbody = tablaCobranzas.querySelector('tbody');
        tbody.innerHTML = ''; // Limpiar tabla
        
        cobranzas.forEach(cobranza => {
            const fila = document.createElement('tr');
            fila.innerHTML = `
                <td>${cobranza.fecha}</td>
                <td>S/. ${parseFloat(cobranza.monto).toFixed(2)}</td>
                <td>${cobranza.tipo}</td>
                <td>${cobranza.usuario}</td>
            `;
            tbody.appendChild(fila);
        });
    }
        // FUNCIÓN CORREGIDA para ver el cronograma desde el formulario de pago
    // FUNCIÓN CORREGIDA para ver el cronograma desde el formulario de pago
    function verCronograma() {
        // Obtener el selector de número de cuotas
        const numeroCuotasSelect = document.getElementById('numero_cuotas_financiamiento');
        
        // Verificar si el elemento existe y obtener su valor
        let numeroCuotas = 12; // Valor por defecto
        if (numeroCuotasSelect && numeroCuotasSelect.value) {
            numeroCuotas = parseInt(numeroCuotasSelect.value);
        }
        
        // Obtener el estado actual para determinar cómo interpretar el campo monto
        const estadoSelect = document.getElementById('estado');
        const estadoActual = estadoSelect ? estadoSelect.value : 'pagado';
        
        // Obtener el campo de monto
        const montoInput = document.getElementById('monto');
        
        if (!montoInput || !montoInput.value || parseMiles(montoInput.value) <= 0) {
            alert('Por favor, ingresa un monto válido mayor a cero');
            return;
        }
        
        // 🎯 CORRECCIÓN PRINCIPAL: Determinar si el monto es cuota mensual o precio total
        let montoPorCuota, precioTotal;
        const montoIngresado = parseMiles(montoInput.value);
        
        // Obtener precio del lote desde PHP
        const precioLoteOriginal = <?php echo isset($clienteEncontrado['precio_lote']) ? $clienteEncontrado['precio_lote'] : 0; ?>;
        
        if (estadoActual === 'contado') {
            // Para contado, el monto ingresado es el precio total
            precioTotal = montoIngresado;
            montoPorCuota = precioTotal; // Una sola cuota
            numeroCuotas = 1;
        } else if (estadoActual === 'financiado') {
            // Para financiado, verificar si hay pago inicial
            const pagoInicialInput = document.getElementById('pago_inicial');
            const pagoInicial = pagoInicialInput ? parseMiles(pagoInicialInput.value) : 0;
            
            if (pagoInicial > 0) {
                // Si hay pago inicial, el monto restante se divide entre cuotas
                precioTotal = precioLoteOriginal;
                const montoRestante = precioTotal - pagoInicial;
                
                // ✅ USAR EL MONTO QUE EL USUARIO INGRESÓ como cuota mensual
                montoPorCuota = montoIngresado;
                
                // Verificar que las cuotas no excedan el monto restante
                const totalCuotas = montoPorCuota * numeroCuotas;
                if (totalCuotas > montoRestante + 1) { // +1 para margen de error de centavos
                    const cuotaSugerida = Math.round((montoRestante / numeroCuotas) * 100) / 100;
                    if (confirm(`⚠️ Las ${numeroCuotas} cuotas de S/. ${fmtMiles(montoPorCuota)} suman S/. ${fmtMiles(totalCuotas)}, pero solo faltan S/. ${fmtMiles(montoRestante)} por pagar.\n\n¿Deseas usar la cuota sugerida de S/. ${fmtMiles(cuotaSugerida)}?`)) {
                        montoPorCuota = cuotaSugerida;
                    }
                }
            } else {
                // Sin pago inicial, el monto es la cuota mensual
                montoPorCuota = montoIngresado;
                precioTotal = montoPorCuota * numeroCuotas;
            }
        } else {
            // Para otros estados (pagado, ajuste_cuota, etc.), el monto es la cuota mensual
            montoPorCuota = montoIngresado;
            precioTotal = montoPorCuota * numeroCuotas;
        }
        
        // CORRECCIÓN: Calcular el ajuste necesario para la última cuota si hay financiamiento
        let ajusteUltimaCuota = 0;
        if (estadoActual === 'financiado' && precioLoteOriginal > 0) {
            const pagoInicialInput = document.getElementById('pago_inicial');
            const pagoInicial = pagoInicialInput ? parseMiles(pagoInicialInput.value) : 0;
            const montoRestante = precioLoteOriginal - pagoInicial;
            const totalCuotasCalculado = montoPorCuota * (numeroCuotas - 1);
            ajusteUltimaCuota = Math.round((montoRestante - totalCuotasCalculado) * 100) / 100;
            
            // Si el ajuste es muy diferente a la cuota normal, mantener cuotas iguales
            if (Math.abs(ajusteUltimaCuota - montoPorCuota) > montoPorCuota * 0.1) {
                ajusteUltimaCuota = montoPorCuota;
            }
        }
        
        // Obtener el DNI del cliente
        const clienteDniInput = document.querySelector('input[name="cliente_dni"]');
        if (!clienteDniInput) {
            alert('Error: No se pudo encontrar el DNI del cliente');
            return;
        }
        const clienteDni = clienteDniInput.value;
        
        // Obtener nombre del cliente de la información mostrada
        const nombreCliente = document.querySelector('.client-info p:nth-child(1) strong')?.nextSibling?.textContent.trim() || '';
        const apellidoCliente = document.querySelector('.client-info p:nth-child(2) strong')?.nextSibling?.textContent.trim() || '';
        const nombreCompleto = `${nombreCliente} ${apellidoCliente}`.trim();
        
        // Limpiar el cuerpo de la tabla
        document.getElementById('cronogramaCuerpo').innerHTML = '';
        
        // ✅ MOSTRAR INFORMACIÓN ACTUALIZADA EN EL TÍTULO
        let tituloInfo = `
            <h4>Cliente: ${nombreCompleto || 'Cliente'}</h4>
            <p><strong>Modalidad:</strong> ${estadoActual === 'contado' ? 'Pago al Contado' : `Financiamiento a ${numeroCuotas} cuota(s)`}</p>
            <p><strong>Cuota mensual:</strong> S/. ${montoPorCuota.toFixed(2)}</p>
        `;
        
        if (estadoActual === 'financiado') {
            const pagoInicialInput = document.getElementById('pago_inicial');
            const pagoInicial = pagoInicialInput ? parseMiles(pagoInicialInput.value) : 0;
            if (pagoInicial > 0) {
                tituloInfo += `<p><strong>Pago inicial:</strong> S/. ${fmtMiles(pagoInicial)}</p>`;
                tituloInfo += `<p><strong>Monto financiado:</strong> S/. ${fmtMiles(precioLoteOriginal - pagoInicial)}</p>`;
            }
            tituloInfo += `<p><strong>Precio total del lote:</strong> S/. ${precioLoteOriginal.toFixed(2)}</p>`;
        } else {
            tituloInfo += `<p><strong>Total a pagar:</strong> S/. ${precioTotal.toFixed(2)}</p>`;
        }
        
        document.getElementById('cronogramaTitulo').innerHTML = tituloInfo;
        
        // Fecha de inicio (usar la fecha actual)
       const fechaInicio = document.getElementById('fecha_pago')?.value || new Date().toISOString().split('T')[0];
const [anioI, mesI, diaI] = fechaInicio.split('-').map(Number);
let fecha = new Date(anioI, mesI - 1, diaI);
        // Nombres de los meses en español
        const meses = ['Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio', 'Julio', 'Agosto', 'Septiembre', 'Octubre', 'Noviembre', 'Diciembre'];
        
        // Generar filas para cada cuota
        for (let i = 1; i <= numeroCuotas; i++) {
            const mesNombre = meses[fecha.getMonth()];
            const anio = fecha.getFullYear();
            const dia = fecha.getDate();
            
            // Formatear fecha para mostrar (DD/MM/YYYY)
            const fechaFormateada = `${dia.toString().padStart(2, '0')}/${(fecha.getMonth() + 1).toString().padStart(2, '0')}/${anio}`;
            
            // ✅ USAR LA CUOTA QUE EL USUARIO ESTABLECIÓ
            let montoCuotaActual = montoPorCuota;
            if (i === numeroCuotas && ajusteUltimaCuota !== 0 && estadoActual === 'financiado') {
                montoCuotaActual = ajusteUltimaCuota;
            }
            
            // Crear fila de la tabla
            const fila = document.createElement('tr');
            fila.innerHTML = `
                <td><strong>${i}</strong></td>
                <td>${mesNombre} ${anio}</td>
                <td>${fechaFormateada}</td>
                <td><strong>S/. ${montoCuotaActual.toFixed(2)}</strong></td>
                <td><span class="badge bg-warning">Pendiente</span></td>
            `;
            
            // Resaltar la cuota actual si es diferente
            if (i === numeroCuotas && ajusteUltimaCuota !== montoPorCuota && estadoActual === 'financiado') {
                fila.style.backgroundColor = '#fff3cd';
                fila.title = 'Última cuota ajustada';
            }
            
            document.getElementById('cronogramaCuerpo').appendChild(fila);
            
            // Avanzar al siguiente mes para la próxima cuota (excepto para contado)
            if (estadoActual !== 'contado' && i < numeroCuotas) {
                fecha.setMonth(fecha.getMonth() + 1);
            }
        }
        
        // Mostrar el modal
        const cronogramaModal = new bootstrap.Modal(document.getElementById('cronogramaModal'));
        cronogramaModal.show();
        
        // Almacenar el cronograma en una variable oculta con valores exactos
        document.getElementById('cronograma_datos').value = JSON.stringify({
            cliente_dni: clienteDni,
            numero_cuotas: numeroCuotas,
            precio_total: precioTotal,
            monto_por_cuota: montoPorCuota,
            ajuste_ultima_cuota: ajusteUltimaCuota,
            fecha_inicio: fechaInicio,
            estado: estadoActual,
            cuota_usuario: montoIngresado // ✅ Guardar la cuota que estableció el usuario
        });
        
        console.log('✅ Cronograma generado con cuota del usuario:', montoIngresado.toFixed(2));
    }
        // Función mejorada para ver el cronograma de un cliente desde el resumen
    function verCronogramaCliente(dni, clienteLoteId = null) {
        // Verificar que tenemos ambos parámetros válidos
        if (!dni) {
            alert('Error: No se proporcionó un DNI válido');
            return;
        }
        
        // Si no se proporciona clienteLoteId, intentar obtenerlo automáticamente
        if (!clienteLoteId) {
            // Buscar en la tabla el primer cliente con ese DNI
            const filaCliente = document.querySelector(`tr[data-dni="${dni}"]`) || 
                            document.querySelector(`td:contains("${dni}")`)?.closest('tr');
            
            if (filaCliente) {
                clienteLoteId = filaCliente.dataset.clienteLoteId || 
                            filaCliente.querySelector('[data-cliente-lote-id]')?.dataset.clienteLoteId;
            }
            
            // Si aún no lo encontramos, hacer una consulta simple primero
            if (!clienteLoteId) {
                console.warn('⚠️ No se encontró cliente_lote_id, intentando con solo DNI...');
                // Hacer una consulta previa para obtener el ID
                fetch(`obtener_cliente_id.php?dni=${encodeURIComponent(dni)}`)
                    .then(response => response.json())
                    .then(data => {
                        if (data.cliente_id) {
                            verCronogramaCliente(dni, data.cliente_id);
                        } else {
                            alert('No se pudo encontrar el cliente específico');
                        }
                    })
                    .catch(error => {
                        console.error('Error obteniendo cliente_id:', error);
                        alert('Error al buscar el cliente');
                    });
                return;
            }
        }
        
        if (!clienteLoteId) {
            alert('Error: No se proporcionó un ID de lote válido');
            return;
        }
        
        // Mostrar indicador de carga
        document.getElementById('cronogramaCuerpo').innerHTML = '<tr><td colspan="5" class="text-center"><div class="spinner-border text-primary" role="status"><span class="visually-hidden">Cargando...</span></div></td></tr>';
        document.getElementById('cronogramaTitulo').innerHTML = '<h4>Cargando datos...</h4>';
        
        // Mostrar el modal mientras carga
        const cronogramaModal = new bootstrap.Modal(document.getElementById('cronogramaModal'));
        cronogramaModal.show();
        
        // Hacer una petición al servidor con AMBOS parámetros
        const url = `cronogramahaci.php?dni=${encodeURIComponent(dni)}&cliente_lote_id=${encodeURIComponent(clienteLoteId)}`;
        
        console.log('🔍 Solicitando cronograma:', url);
        
        fetch(url)
            .then(response => {
                if (!response.ok) {
                    throw new Error('Error en la respuesta del servidor: ' + response.status);
                }
                return response.json();
            })
            .then(data => {
                if (data.error) {
                    throw new Error(data.error);
                }
                
                console.log('✅ Cronograma recibido:', data);
                
                // Llenar el modal con los datos del cliente
                const infoAdicional = data.resumen ? 
                    `<p><strong>Monto por cuota:</strong> S/. ${data.resumen.monto_por_cuota.toFixed(2)}</p>
                    <p><strong>Total cronograma:</strong> S/. ${data.resumen.total_cronograma.toFixed(2)}</p>` : '';
                
                document.getElementById('cronogramaTitulo').innerHTML = `
                    <h4>Cliente: ${data.cliente.nombres} ${data.cliente.apellidos}</h4>
                    <p><strong>Lote:</strong> ${data.cliente.manzana}-${data.cliente.lote}</p>
                    <p><strong>Modalidad:</strong> Financiamiento a ${data.cuotas.length} cuota(s)</p>
                    <p><strong>Precio total:</strong> S/. ${parseFloat(data.cliente.precio_lote).toFixed(2)}</p>
                    ${infoAdicional}
                `;
                
                // Limpiar el cuerpo de la tabla
                document.getElementById('cronogramaCuerpo').innerHTML = '';
                
                // Nombres de los meses en español
                const meses = ['Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio', 'Julio', 'Agosto', 'Septiembre', 'Octubre', 'Noviembre', 'Diciembre'];
                
                // Mostrar cada cuota
                data.cuotas.forEach((cuota, index) => {
                    const fecha = new Date(cuota.fecha_vencimiento);
                    const mesNombre = meses[fecha.getMonth()];
                    const anio = fecha.getFullYear();
                    const dia = fecha.getDate();
                    
                    // Formatear fecha DD/MM/YYYY
                    const fechaFormateada = `${dia.toString().padStart(2, '0')}/${(fecha.getMonth() + 1).toString().padStart(2, '0')}/${anio}`;
                    
                    // Determinar estado visual
                    let estadoHTML;
                    switch(cuota.estado) {
                        case 'pagado':
                            estadoHTML = '<span class="badge bg-success">Pagado</span>';
                            break;
                        case 'atrasado':
                            estadoHTML = '<span class="badge bg-danger">Atrasado</span>';
                            break;
                        default:
                            estadoHTML = '<span class="badge bg-warning">Pendiente</span>';
                    }
                    
                    const fila = document.createElement('tr');
                    fila.innerHTML = `
                        <td><strong>${cuota.numero_cuota || index + 1}</strong></td>
                        <td>${mesNombre} ${anio}</td>
                        <td>${fechaFormateada}</td>
                        <td><strong>S/. ${parseFloat(cuota.monto).toFixed(2)}</strong></td>
                        <td>${estadoHTML}</td>
                    `;
                    
                    // Resaltar filas pagadas con fondo verde claro
                    if (cuota.estado === 'pagado') {
                        fila.style.backgroundColor = '#d1edff';
                    }
                    
                    document.getElementById('cronogramaCuerpo').appendChild(fila);
                });
                
                // Actualizar gráfico con los datos reales de la BD
                if (data.cuotas && data.cuotas.length > 0) {
                    renderCronogramaGrafico(data.cuotas);
                } else {
                    document.getElementById('cronogramaCuerpo').innerHTML = `
                        <tr><td colspan="5" class="text-center text-info">
                            No hay cuotas programadas para este cliente
                        </td></tr>
                    `;
                }
            })
            .catch(error => {
                console.error('❌ Error:', error);
                document.getElementById('cronogramaTitulo').innerHTML = '<h4>Error al cargar cronograma</h4>';
                document.getElementById('cronogramaCuerpo').innerHTML = `
                    <tr><td colspan="5" class="text-center text-danger">
                        <i class="fas fa-exclamation-triangle"></i><br>
                        No se pudo cargar el cronograma de pagos:<br>
                        <strong>${error.message}</strong>
                    </td></tr>
                `;
            });
    }

    // Función auxiliar para obtener el cliente_lote_id desde la tabla de resumen
    function obtenerClienteLoteId(fila) {
        // Buscar el cliente_lote_id en los datos de la fila
        // Esto puede estar en un atributo data-, un input hidden, etc.
        const clienteLoteId = fila.dataset.clienteLoteId || 
                            fila.querySelector('[data-cliente-lote-id]')?.dataset.clienteLoteId ||
                            fila.querySelector('input[name*="cliente_id"]')?.value;
        
        return clienteLoteId;
    }
        // Efecto menú móvil y navegación
        const botonMenu = document.getElementById('boton_menu');
        const navPrincipal = document.getElementById('nav_principal');
        const overlayMenu = document.getElementById('overlay_menu');

        if (botonMenu && navPrincipal && overlayMenu) {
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
        }

        // Efecto de scroll
        const headerPrincipal = document.getElementById('header_principal');
        const logoImg = document.getElementById('logo_img');

        if (headerPrincipal) {
            window.addEventListener('scroll', () => {
                if (window.scrollY > 30) {
                    headerPrincipal.classList.add('scrolled');
                } else {
                    headerPrincipal.classList.remove('scrolled');
                }
            });
        }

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
                if (navPrincipal && navPrincipal.classList.contains('menu_visible')) {
                    botonMenu.classList.remove('activo');
                    navPrincipal.classList.remove('menu_visible');
                    overlayMenu.classList.remove('visible');
                    document.body.style.overflow = '';
                }
            });
            
            // Efecto hover mejorado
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
        function imprimirCronograma() {
        // Crear un elemento para contener lo que queremos imprimir
        const contenidoImprimir = document.createElement('div');
        
        // Copiar el título y la tabla del cronograma
        const titulo = document.getElementById('cronogramaTitulo').cloneNode(true);
        const tabla = document.getElementById('tablaCronograma').cloneNode(true);
        
        // Añadir estilos para la impresión
        contenidoImprimir.innerHTML = `
            <style>
                body {
                    font-family: Arial, sans-serif;
                    margin: 20px;
                }
                table {
                    width: 100%;
                    border-collapse: collapse;
                    margin-top: 20px;
                }
                table, th, td {
                    border: 1px solid #ddd;
                }
                th, td {
                    padding: 10px;
                    text-align: left;
                }
                th {
                    background-color: #f2f2f2;
                }
                .text-center {
                    text-align: center;
                }
                h2 {
                    margin-bottom: 20px;
                }
                .encabezado {
                    margin-bottom: 30px;
                }
                .fecha-impresion {
                    font-size: 12px;
                    margin-top: 30px;
                    text-align: right;
                    color: #777;
                }
            </style>
            <div class="encabezado">
                <h2 class="text-center">Sistema de Cobranza - Cronograma de Pagos</h2>
            </div>
        `;
        
        // Añadir el título y la tabla
        contenidoImprimir.appendChild(titulo);
        contenidoImprimir.appendChild(tabla);
        
        // Añadir fecha de impresión
        const fechaImpresion = document.createElement('div');
        fechaImpresion.className = 'fecha-impresion';
        fechaImpresion.textContent = 'Fecha de impresión: ' + new Date().toLocaleDateString();
        contenidoImprimir.appendChild(fechaImpresion);
        
        // Crear una ventana para imprimir
        const ventanaImpresion = window.open('', '_blank');
        ventanaImpresion.document.write('<html><head><title>Cronograma de Pagos</title></head><body>');
        ventanaImpresion.document.write(contenidoImprimir.innerHTML);
        ventanaImpresion.document.write('</body></html>');
        ventanaImpresion.document.close();
        
        // Esperar a que los estilos se carguen y luego imprimir
        setTimeout(function() {
            ventanaImpresion.print();
            ventanaImpresion.close();
        }, 250);
    }

    // ═══════════════════════════════════════════════════════
    //  CRONOGRAMA GRÁFICO
    // ═══════════════════════════════════════════════════════
    var _cronoData = [];

    function renderCronogramaGrafico(cuotas) {
        if (!cuotas || cuotas.length === 0) {
            document.getElementById('cronogramaGraficoWrap').innerHTML =
                '<div class="text-center py-4 text-muted">Sin datos de cronograma.</div>';
            return;
        }
        _cronoData = cuotas;
        const hoy = new Date(); hoy.setHours(0,0,0,0);
        let pagadas=0, vencidas=0, proximaIdx=-1;
        let sumPagado=0, sumTotal=0;
        cuotas.forEach(function(c, i) {
            const est = (c.estado||'').toLowerCase().trim();
            const fv  = c.fecha_vencimiento ? new Date((c.fecha_vencimiento+'').replace(/-/g,'/')) : null;
            sumTotal += parseFloat(c.monto||0);
            if (est === 'pagado') { pagadas++; sumPagado += parseFloat(c.monto||0); }
            else if (fv && fv < hoy) { vencidas++; }
            else if (proximaIdx === -1) { proximaIdx = i; }
        });
        const pendientes = cuotas.length - pagadas - vencidas;
        const pct = cuotas.length > 0 ? Math.round(pagadas / cuotas.length * 100) : 0;
        const pctVenc = cuotas.length > 0 ? Math.round(vencidas / cuotas.length * 100) : 0;
        const saldo = sumTotal - sumPagado;
        const meses = ['Ene','Feb','Mar','Abr','May','Jun','Jul','Ago','Sep','Oct','Nov','Dic'];
        function fmt(n) { return parseFloat(n||0).toLocaleString('es-PE',{minimumFractionDigits:2,maximumFractionDigits:2}); }

        var cards = cuotas.map(function(c, i) {
            const est = (c.estado||'').toLowerCase().trim();
            const fv  = c.fecha_vencimiento ? new Date((c.fecha_vencimiento+'').replace(/-/g,'/')) : null;
            var cls, icon, label;
            if (est === 'pagado')        { cls='cc-pagado';    icon='bi-check-circle-fill';       label='Pagado'; }
            else if (fv && fv < hoy)     { cls='cc-vencido';   icon='bi-exclamation-triangle-fill'; label='Vencido'; }
            else if (i === proximaIdx)   { cls='cc-proximo';   icon='bi-clock-fill';               label='Próxima'; }
            else                         { cls='cc-pendiente'; icon='bi-circle';                    label='Pendiente'; }
            var mesStr = fv ? meses[fv.getMonth()]+' '+fv.getFullYear() : '';
            var fechaStr = fv ? fv.getDate().toString().padStart(2,'0')+'/'+(fv.getMonth()+1).toString().padStart(2,'0')+'/'+fv.getFullYear() : '';
            return '<div class="crono-card '+cls+'">'+
                '<div class="cc-num">Cuota '+(c.numero_cuota||i+1)+'</div>'+
                '<div class="cc-mes">'+mesStr+'</div>'+
                '<div class="cc-fecha">'+fechaStr+'</div>'+
                '<div class="cc-monto">S/ '+fmt(c.monto||0)+'</div>'+
                '<div class="cc-icon"><i class="bi '+icon+'"></i> <span style="font-size:.68rem">'+label+'</span></div>'+
            '</div>';
        }).join('');

        document.getElementById('cronogramaGraficoWrap').innerHTML =
        '<div style="background:#f8f9fa;border-radius:12px;padding:18px 20px;margin-bottom:16px;">'+
            '<div style="display:flex;align-items:center;gap:22px;flex-wrap:wrap;">'+
                '<div class="crono-ring-wrap" style="--pct-pag:'+pct+'%;--pct-venc:'+(pct+pctVenc)+'%;">'+
                    '<div class="crono-ring"></div>'+
                    '<div class="crono-ring-pct"><strong>'+pct+'%</strong><small>pagado</small></div>'+
                '</div>'+
                '<div class="crono-stats">'+
                    '<div class="crono-stat" style="border-left:4px solid #27ae60"><div class="cs-val" style="color:#27ae60">'+pagadas+'</div><div class="cs-lbl">Pagadas</div></div>'+
                    '<div class="crono-stat" style="border-left:4px solid #e74c3c"><div class="cs-val" style="color:#e74c3c">'+vencidas+'</div><div class="cs-lbl">Vencidas</div></div>'+
                    '<div class="crono-stat" style="border-left:4px solid #95a5a6"><div class="cs-val" style="color:#95a5a6">'+pendientes+'</div><div class="cs-lbl">Pendientes</div></div>'+
                    '<div class="crono-stat" style="border-left:4px solid #2c3e50"><div class="cs-val" style="color:#2c3e50;font-size:.95rem">S/ '+fmt(sumPagado)+'</div><div class="cs-lbl">Pagado</div></div>'+
                    '<div class="crono-stat" style="border-left:4px solid #e91e8c"><div class="cs-val" style="color:#e91e8c;font-size:.95rem">S/ '+fmt(saldo)+'</div><div class="cs-lbl">Saldo</div></div>'+
                '</div>'+
            '</div>'+
            '<div style="margin-top:14px;">'+
                '<div style="display:flex;justify-content:space-between;font-size:.78rem;margin-bottom:5px;">'+
                    '<span><span style="background:#27ae60;color:#fff;padding:1px 7px;border-radius:8px;">✓ '+pagadas+' pagadas</span></span>'+
                    '<span>'+cuotas.length+' cuotas en total</span>'+
                '</div>'+
                '<div style="height:12px;background:#e9ecef;border-radius:8px;overflow:hidden;">'+
                    '<div style="height:100%;width:'+(pct+pctVenc)+'%;background:#e74c3c;border-radius:8px;"></div>'+
                '</div>'+
                '<div style="height:12px;background:transparent;border-radius:8px;overflow:hidden;margin-top:-12px;">'+
                    '<div style="height:100%;width:'+pct+'%;background:#27ae60;border-radius:8px;"></div>'+
                '</div>'+
            '</div>'+
            '<div class="crono-legend mt-2">'+
                '<span><span class="cl-dot" style="background:#27ae60"></span>Pagado</span>'+
                '<span><span class="cl-dot" style="background:#e74c3c"></span>Vencido</span>'+
                '<span><span class="cl-dot" style="background:#e67e22"></span>Próxima</span>'+
                '<span><span class="cl-dot" style="background:#95a5a6"></span>Pendiente</span>'+
            '</div>'+
        '</div>'+
        '<div class="crono-grid">'+cards+'</div>';
    }

    function _parseFechaDMY(s) {
        if (!s) return null;
        var p = s.split('/');
        if (p.length === 3) return p[2]+'-'+p[1]+'-'+p[0];
        return s;
    }

    function _construirGraficoDesdeTabla() {
        var filas = document.querySelectorAll('#cronogramaCuerpo tr');
        if (!filas.length) return;
        var cuotas = [];
        filas.forEach(function(tr) {
            var celdas = tr.querySelectorAll('td');
            if (celdas.length < 5) return;
            var num   = parseInt(celdas[0].innerText) || cuotas.length+1;
            var fecha = _parseFechaDMY((celdas[2].innerText||'').trim());
            var monto = parseFloat((celdas[3].innerText||'0').replace(/[^0-9.]/g,'')) || 0;
            var badge = celdas[4].querySelector('.badge');
            var est   = badge ? badge.innerText.trim().toLowerCase() : 'pendiente';
            cuotas.push({ numero_cuota: num, fecha_vencimiento: fecha, monto: monto, estado: est });
        });
        renderCronogramaGrafico(cuotas);
    }

    function abrirCronogramaGrafico() {
        var montoInput = document.getElementById('monto');
        var val = montoInput ? parseMiles(montoInput.value||'0') : 0;
        var placeholder = montoInput ? parseMiles((montoInput.placeholder||'').replace(/[^0-9.]/g,'')) : 0;
        if (val > 0 || placeholder > 0) {
            verCronograma();
            setTimeout(function(){
                document.getElementById('tab-grafico-btn').click();
                _construirGraficoDesdeTabla();
            }, 100);
        } else {
            alert('Ingresa un monto primero para generar el cronograma.');
        }
    }

    function togglePagoInicialReserva() {
        const estado = document.getElementById('estado');
        const divPagoInicial = document.getElementById('div_pago_inicial');
        const divMontoReserva = document.getElementById('div_monto_reserva');
        const numeroCuotas = document.getElementById('numero_cuotas');
        
        // VALIDAR QUE LOS ELEMENTOS EXISTAN
        if (!estado || !divPagoInicial || !divMontoReserva || !numeroCuotas) {
            console.warn('Elementos no encontrados para togglePagoInicialReserva');
            return;
        }
        
        // Ocultar todos primero
        divPagoInicial.style.display = 'none';
        divMontoReserva.style.display = 'none';
        
        // Mostrar según el estado seleccionado
        if (estado.value === 'financiado') {
            divPagoInicial.style.display = 'block';
            numeroCuotas.disabled = false;
        } else if (estado.value === 'reservado') {
            divMontoReserva.style.display = 'block';
            numeroCuotas.disabled = true;
        } else {
            numeroCuotas.disabled = (estado.value !== 'financiado');
        }
    }
    // Ejecutar al cargar la página
    document.addEventListener('DOMContentLoaded', function() {
        togglePagoInicialReserva();
    });
    document.addEventListener('DOMContentLoaded', function() {
        // Inicializar campos cuando se carga la página
        mostrarCamposAdicionales();
        
        // Si ya hay un cliente cargado y tiene cuota mensual, mostrarla
        const montoInput = document.getElementById("monto");
        const cuotaActual = <?php echo isset($clienteEncontrado['cuota_mensual']) ? $clienteEncontrado['cuota_mensual'] : 0; ?>;
        
        if (montoInput && cuotaActual > 0) {
            montoInput.value = fmtMiles(cuotaActual);
            
            const helperText = document.getElementById('helper-cuota');
            if (helperText) {
                helperText.textContent = `Cuota mensual establecida: S/. ${fmtMiles(cuotaActual)}`;
            }
        }
    });
    document.addEventListener('DOMContentLoaded', function() {
        const montoInput = document.getElementById("monto");
        const labelMonto = document.getElementById("label-monto");
        const hintEditable = document.getElementById("hint-editable");
        
        if (montoInput) {
            // Cuando el campo tiene focus y hay referencia
            montoInput.addEventListener('focus', function() {
                if (this.classList.contains("referencia-automatica")) {
                    labelMonto.classList.add("tiene-sugerencia");
                    hintEditable.style.display = "inline";
                    
                    const helperText = document.getElementById('helper-cuota');
                    if (helperText) {
                        helperText.classList.add("destacado");
                        helperText.textContent = "✏️ Puedes editar este valor o mantener la sugerencia";
                    }
                }
            });
            
            // Cuando pierde el focus
            montoInput.addEventListener('blur', function() {
                labelMonto.classList.remove("tiene-sugerencia");
                hintEditable.style.display = "none";
                
                const helperText = document.getElementById('helper-cuota');
                if (helperText) {
                    helperText.classList.remove("destacado");
                }
            });
            
            // Cuando el usuario empieza a escribir
            montoInput.addEventListener('input', function() {
                if (this.value && this.value.length > 0) {
                    const helperText = document.getElementById('helper-cuota');
                    if (helperText) {
                        helperText.textContent = `💰 Cuota establecida: S/. ${fmtMiles(parseMiles(this.value))}`;
                        helperText.style.color = "#28a745";
                    }
                }
            });
        }
    });
    function resetearCuotaAutomatica() {
        usuarioEditoCuotaManualmente = false;
        const btnReset = document.getElementById("btn-resetear-cuota");
        const estado = document.getElementById("estado").value;
        
        if (btnReset) {
            btnReset.style.display = "none";
        }
        
        // Recalcular según el estado actual
        if (estado === "financiado") {
            calcularCuotaFinanciamiento()
        } else {
            // Para otros estados, volver a mostrar la referencia correspondiente
            mostrarCamposAdicionales();
        }
        
        const helperText = document.getElementById('helper-cuota');
        if (helperText) {
            helperText.innerHTML = '🔄 <strong style="color: #0d6efd;">Cuota automática reactivada</strong>';
            helperText.style.color = "#0d6efd";
            
            // Volver al texto normal después de 2 segundos
            setTimeout(() => {
                helperText.style.color = "#6c757d";
                helperText.style.fontWeight = "normal";
            }, 2000);
        }
    }


    // NUEVA FUNCIÓN: Mostrar información dinámica cuando cambian los valores
    function actualizarCalculosEnTiempoReal() {
        const precioLote = <?php echo isset($clienteEncontrado['precio_lote']) ? $clienteEncontrado['precio_lote'] : 0; ?>;
        const totalPagadoAnterior = <?php echo isset($clienteEncontrado['total_pagado']) ? $clienteEncontrado['total_pagado'] : 0; ?>;
        const pagoInicialInput = document.getElementById("pago_inicial");
        const numeroCuotasSelect = document.getElementById("numero_cuotas_financiamiento");
        
        if (pagoInicialInput && numeroCuotasSelect) {
            // 🔥 CORRECCIÓN PRINCIPAL: Event listener mejorado para pago inicial
            pagoInicialInput.addEventListener('input', function() {
                const estado = document.getElementById("estado").value;
                console.log("🔄 Detectado cambio en pago inicial:", this.value);
                console.log("🔄 Estado actual:", estado);
                console.log("🔄 Usuario editó manualmente:", usuarioEditoCuotaManualmente);
                console.log("🔄 Total pagado anterior (reserva):", totalPagadoAnterior);
                
                if (estado === "financiado" && !usuarioEditoCuotaManualmente) {
                    console.log("✅ Recalculando con reserva previa...");
                    // FORZAR el reset del flag antes del cálculo
                    usuarioEditoCuotaManualmente = false;
                    
                    // Ejecutar el cálculo con un pequeño delay para asegurar que el valor se actualizó
                    setTimeout(() => {
                        calcularCuotaFinanciamiento();
                    }, 50);
                } else {
                    console.log("❌ No se recalcula:", estado !== "financiado" ? "Estado no es financiado" : "Usuario editó manualmente");
                }
            });
            
            // Event listener para número de cuotas (sin cambios)
            numeroCuotasSelect.addEventListener('change', function() {
                const estado = document.getElementById("estado").value;
                console.log("🔄 Detectado cambio en número de cuotas:", this.value);
                
                if (estado === "financiado" && !usuarioEditoCuotaManualmente) {
                    console.log("✅ Recalculando por cambio de cuotas...");
                    usuarioEditoCuotaManualmente = false;
                    
                    setTimeout(() => {
                        calcularCuotaFinanciamiento();
                    }, 50);
                }
            });
        }
    }
    function calcularCuotaFinanciamiento() {
        const precioLote = <?php echo isset($clienteEncontrado['precio_lote']) ? $clienteEncontrado['precio_lote'] : 0; ?>;
        const totalPagadoAnterior = <?php echo isset($clienteEncontrado['total_pagado']) ? $clienteEncontrado['total_pagado'] : 0; ?>;
        const pagoInicialInput = document.getElementById("pago_inicial");
        const numeroCuotasSelect = document.getElementById("numero_cuotas_financiamiento");
        const montoInput = document.getElementById("monto");
        
        console.log("🧮 Iniciando cálculo de cuota con reserva...");
        console.log("📊 Precio lote:", precioLote);
        console.log("📊 Total pagado anterior (reserva):", totalPagadoAnterior);
        
        if (precioLote > 0 && numeroCuotasSelect && montoInput) {
            const numeroCuotas = parseInt(numeroCuotasSelect.value) || 12;
            const pagoInicialNuevo = parseMiles(pagoInicialInput?.value);
            
            console.log("📊 Número de cuotas:", numeroCuotas);
            console.log("📊 Pago inicial nuevo:", pagoInicialNuevo);
            
            // 🔥 CORRECCIÓN CLAVE: Sumar TODOS los pagos previos (reservas) + nuevo inicial
            const pagoInicialTotal = pagoInicialNuevo + totalPagadoAnterior;
            
            console.log("📊 Pago inicial total (reserva + inicial):", pagoInicialTotal);
            
            // Calcular monto restante considerando TODO lo ya pagado
            const montoRestante = precioLote - pagoInicialTotal;
            
            console.log("📊 Monto restante a financiar:", montoRestante);
            
            // Validar que el monto restante sea positivo
            if (montoRestante <= 0) {
                console.log("✅ Lote completamente pagado");
                // Ya se pagó todo o más del precio del lote
                montoInput.value = "";
                montoInput.placeholder = "Lote ya pagado completamente";
                montoInput.style.color = "#28a745";
                montoInput.style.fontStyle = "italic";
                montoInput.classList.add("referencia-automatica");
                
                const helperText = document.getElementById('helper-cuota');
                if (helperText) {
                    helperText.textContent = `✅ Lote completamente pagado. Total: S/. ${pagoInicialTotal.toFixed(2)} de S/. ${precioLote.toFixed(2)}`;
                    helperText.style.color = "#28a745";
                }
                return;
            }
            
            // Calcular cuota mensual
            const cuotaCalculada = Math.round((montoRestante / numeroCuotas) * 100) / 100;
            
            console.log("✅ Cuota calculada:", cuotaCalculada);
            
            // 🔥 FORZAR la actualización visual
            montoInput.value = "";
            montoInput.placeholder = `Sugerida: S/. ${fmtMiles(cuotaCalculada)}`;
            montoInput.style.color = "#999";
            montoInput.style.fontStyle = "italic";
            montoInput.classList.add("referencia-automatica");
            
            // Actualizar helper text con información detallada
            const helperText = document.getElementById('helper-cuota');
            if (helperText) {
                let textoHelper = `💰 Cuota calculada: S/. ${cuotaCalculada.toFixed(2)} (${numeroCuotas} cuotas)`;
                
                // Mostrar desglose detallado
                textoHelper += `\n📊 Desglose: Precio S/. ${precioLote.toFixed(2)}`;
                
                if (totalPagadoAnterior > 0) {
                    textoHelper += ` - Reserva previa S/. ${totalPagadoAnterior.toFixed(2)}`;
                }
                
                if (pagoInicialNuevo > 0) {
                    textoHelper += ` - Inicial nuevo S/. ${pagoInicialNuevo.toFixed(2)}`;
                }
                
                textoHelper += ` = Por financiar S/. ${montoRestante.toFixed(2)}`;
                
                helperText.innerHTML = textoHelper.replace(/\n/g, '<br>');
                helperText.style.color = "#17a2b8";
                helperText.style.whiteSpace = "normal";
            }
            
            // Manejar el focus
            montoInput.onfocus = function() {
                if (this.classList.contains("referencia-automatica")) {
                    this.value = fmtMiles(cuotaCalculada);
                    this.style.color = "#000";
                    this.style.fontStyle = "normal";
                    this.classList.remove("referencia-automatica");
                    this.select();
                    
                    // Actualizar helper al hacer focus
                    const helperText = document.getElementById('helper-cuota');
                    if (helperText) {
                        helperText.textContent = `✏️ Cuota seleccionada: S/. ${cuotaCalculada.toFixed(2)} - Puedes editarla`;
                        helperText.style.color = "#495057";
                    }
                }
            };
            
            // Si el usuario empieza a escribir directamente
            montoInput.oninput = function() {
                if (this.classList.contains("referencia-automatica")) {
                    this.style.color = "#000";
                    this.style.fontStyle = "normal";
                    this.classList.remove("referencia-automatica");
                }
            };
            
            console.log(`🎯 Cálculo completado exitosamente: 
                Precio lote: S/. ${precioLote.toFixed(2)}
                Reserva previa: S/. ${totalPagadoAnterior.toFixed(2)}
                Inicial nuevo: S/. ${pagoInicialNuevo.toFixed(2)}
                Total inicial: S/. ${pagoInicialTotal.toFixed(2)}
                Por financiar: S/. ${montoRestante.toFixed(2)}
                Cuota mensual: S/. ${cuotaCalculada.toFixed(2)}`);
        }
    }

    document.addEventListener('DOMContentLoaded', function() {
        const botonMenu = document.getElementById('boton_menu');
        const navPrincipal = document.getElementById('nav_principal');
        const overlay = document.querySelector('.discreto_overlay');

        // Verificar que los elementos existen
        if (!botonMenu || !navPrincipal) {
            console.error('No se encontraron los elementos del menú');
            return;
        }

        // Función para toggle del menú
        function toggleMenu() {
            botonMenu.classList.toggle('activo');
            navPrincipal.classList.toggle('menu_visible');
            if (overlay) {
                overlay.classList.toggle('visible');
            }
            document.body.classList.toggle('menu_abierto');
        }

        // Función para cerrar menú
        function cerrarMenu() {
            botonMenu.classList.remove('activo');
            navPrincipal.classList.remove('menu_visible');
            if (overlay) {
                overlay.classList.remove('visible');
            }
            document.body.classList.remove('menu_abierto');
        }

        // Event listener para el botón
        botonMenu.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            toggleMenu();
        });

        // Event listener para el overlay
        if (overlay) {
            overlay.addEventListener('click', cerrarMenu);
        }

        // Cerrar menú al hacer clic en enlaces (solo en móvil)
        const enlaces = document.querySelectorAll('.encantador_enlace');
        enlaces.forEach(enlace => {
            enlace.addEventListener('click', function() {
                if (window.innerWidth <= 900) {
                    setTimeout(cerrarMenu, 100); // Pequeño delay para mejor UX
                }
            });
        });

        // Cerrar menú al cambiar tamaño de ventana
        window.addEventListener('resize', function() {
            if (window.innerWidth > 900) {
                cerrarMenu();
            }
        });
    });
    // ==================================================================================
    // FUNCIÓN PARA MOSTRAR/OCULTAR CAMPOS DE FACTURACIÓN
    // ==================================================================================
    function toggleDatosFacturacion() {
        const tipoComprobante = document.getElementById('tipo_comprobante_emitir');
        const camposFacturacion = document.getElementById('campos_facturacion');
        const tipoOperacionBoletaContainer = document.getElementById('tipo_operacion_boleta_container');
        const tipoExoneracionBoletaContainer = document.getElementById('tipo_exoneracion_boleta_container');
        
        if (!tipoComprobante) return;
        
        if (tipoComprobante.value === '01') {
            // FACTURA: Mostrar campos de facturación (sin cambios)
            camposFacturacion.style.display = 'block';
            
            // Ocultar selectores de boleta
            if (tipoOperacionBoletaContainer) {
                tipoOperacionBoletaContainer.style.display = 'none';
            }
            if (tipoExoneracionBoletaContainer) {
                tipoExoneracionBoletaContainer.style.display = 'none';
            }
            
            // Hacer obligatorios los campos de factura
            document.getElementById('cliente_ruc').required = true;
            document.getElementById('cliente_razon_social').required = true;
            document.getElementById('cliente_direccion_fiscal').required = true;
            
            camposFacturacion.style.opacity = '0';
            setTimeout(() => {
                camposFacturacion.style.transition = 'opacity 0.3s ease-in';
                camposFacturacion.style.opacity = '1';
            }, 10);
            
            const rucInput = document.getElementById('cliente_ruc');
            rucInput.addEventListener('input', function() {
                this.value = this.value.replace(/[^0-9]/g, '');
                
                if (this.value.length === 11) {
                    if (this.value.startsWith('10') || this.value.startsWith('20')) {
                        this.classList.remove('is-invalid');
                        this.classList.add('is-valid');
                    } else {
                        this.classList.remove('is-valid');
                        this.classList.add('is-invalid');
                    }
                } else if (this.value.length > 0) {
                    this.classList.add('is-invalid');
                    this.classList.remove('is-valid');
                }
            });
            
        } else if (tipoComprobante.value === '03') {
            // ✅ BOLETA: Ocultar campos de facturación, MOSTRAR selector de operación
            camposFacturacion.style.display = 'none';
            
            // Mostrar selectores de boleta
            if (tipoOperacionBoletaContainer) {
                tipoOperacionBoletaContainer.style.display = 'block';
            }
            
            // Controlar visibilidad del tipo de exoneración según la selección
            const tipoOperacionBoleta = document.getElementById('tipo_operacion_boleta');
            if (tipoOperacionBoleta && tipoOperacionBoleta.value === 'sin_igv') {
                if (tipoExoneracionBoletaContainer) {
                    tipoExoneracionBoletaContainer.style.display = 'block';
                }
            } else {
                if (tipoExoneracionBoletaContainer) {
                    tipoExoneracionBoletaContainer.style.display = 'none';
                }
            }
            
            document.getElementById('cliente_ruc').required = false;
            document.getElementById('cliente_razon_social').required = false;
            document.getElementById('cliente_direccion_fiscal').required = false;
            
        } else {
            // SIN COMPROBANTE
            camposFacturacion.style.display = 'none';
            
            if (tipoOperacionBoletaContainer) {
                tipoOperacionBoletaContainer.style.display = 'none';
            }
            if (tipoExoneracionBoletaContainer) {
                tipoExoneracionBoletaContainer.style.display = 'none';
            }
            
            document.getElementById('cliente_ruc').required = false;
            document.getElementById('cliente_razon_social').required = false;
            document.getElementById('cliente_direccion_fiscal').required = false;
            
            document.getElementById('cliente_ruc').classList.remove('is-valid', 'is-invalid');
        }
    }
    // ==================================================================================
    // NUEVA FUNCIÓN: Calcular totales para BOLETAS con/sin IGV
    // ==================================================================================
    function recalcularTotalesBoleta() {
        const tipoOperacionBoleta = document.getElementById('tipo_operacion_boleta');
        const tipoExoneracionBoletaContainer = document.getElementById('tipo_exoneracion_boleta_container');
        const montoInput = document.getElementById('monto');
        
        if (!tipoOperacionBoleta || !montoInput) return;
        
        const monto = parseMiles(montoInput.value);
        const tipoOperacion = tipoOperacionBoleta.value;
        
        // Mostrar/ocultar selector de tipo de exoneración
        if (tipoOperacion === 'sin_igv') {
            if (tipoExoneracionBoletaContainer) {
                tipoExoneracionBoletaContainer.style.display = 'block';
            }
        } else {
            if (tipoExoneracionBoletaContainer) {
                tipoExoneracionBoletaContainer.style.display = 'none';
            }
        }
        
        // Calcular totales
        let subtotal = 0;
        let igv = 0;
        let total = 0;
        
        if (tipoOperacion === 'con_igv') {
            // CON IGV: el monto incluye impuesto
            total = monto;
            subtotal = Math.round((total / 1.18) * 100) / 100;
            igv = Math.round((total - subtotal) * 100) / 100;
        } else {
            // SIN IGV: el monto es la base
            subtotal = monto;
            igv = 0;
            total = monto;
        }
        
        console.log('✅ BOLETA - Totales calculados:', {
            tipo: tipoOperacion,
            monto_ingresado: monto,
            subtotal: subtotal,
            igv: igv,
            total: total
        });
        
        // Nota: Los totales se calcularán en el backend al generar el comprobante
    }

    // Validación del formulario
    document.addEventListener('DOMContentLoaded', function() {
        const forms = document.querySelectorAll('form');
        
        forms.forEach(form => {
            if (form.querySelector('button[name="registrar_pago"]')) {
                form.addEventListener('submit', function(e) {
                    const tipoComprobante = document.getElementById('tipo_comprobante_emitir');
                    
                    if (!tipoComprobante) return true;
                    
                    if (tipoComprobante.value === '01') {
                        const ruc = document.getElementById('cliente_ruc').value.trim();
                        const razonSocial = document.getElementById('cliente_razon_social').value.trim();
                        const direccionFiscal = document.getElementById('cliente_direccion_fiscal').value.trim();
                        
                        if (!ruc || ruc.length !== 11) {
                            e.preventDefault();
                            alert('⚠️ ERROR: El RUC debe tener exactamente 11 dígitos');
                            document.getElementById('cliente_ruc').focus();
                            return false;
                        }
                        
                        if (!ruc.startsWith('10') && !ruc.startsWith('20')) {
                            e.preventDefault();
                            alert('⚠️ ERROR: El RUC debe empezar con 10 o 20');
                            document.getElementById('cliente_ruc').focus();
                            return false;
                        }
                        
                        if (!razonSocial) {
                            e.preventDefault();
                            alert('⚠️ ERROR: Debe ingresar la Razón Social');
                            document.getElementById('cliente_razon_social').focus();
                            return false;
                        }
                        
                        if (!direccionFiscal) {
                            e.preventDefault();
                            alert('⚠️ ERROR: Debe ingresar la Dirección Fiscal');
                            document.getElementById('cliente_direccion_fiscal').focus();
                            return false;
                        }
                        
                        const confirmar = confirm(
                            '📄 CONFIRMAR FACTURA\n\n' +
                            'RUC: ' + ruc + '\n' +
                            'Razón Social: ' + razonSocial + '\n' +
                            'Dirección: ' + direccionFiscal + '\n\n' +
                            '¿Los datos son correctos?'
                        );
                        
                        if (!confirmar) {
                            e.preventDefault();
                            return false;
                        }
                    }
                });
            }
        });
        
        // Inicializar al cargar
        toggleDatosFacturacion();
    });
    // ==================================================================================
    // CÁLCULO AUTOMÁTICO DE TOTALES SEGÚN TIPO DE OPERACIÓN
    // ==================================================================================
    function recalcularTotalesFactura() {
        const tipoOperacion = document.getElementById('tipo_operacion_factura');
        const tipoExoneracion = document.getElementById('tipo_exoneracion');
        const montoInput = document.getElementById('monto');
        
        if (!tipoOperacion || !montoInput) return;
        
        const monto = parseMiles(montoInput.value);
        
        // Habilitar/deshabilitar selector de exoneración
        if (tipoOperacion.value === 'sin_igv') {
            tipoExoneracion.disabled = false;
            tipoExoneracion.required = true;
        } else {
            tipoExoneracion.disabled = true;
            tipoExoneracion.required = false;
            tipoExoneracion.value = '';
        }
        
        let subtotal = 0;
        let igv = 0;
        let total = 0;
        let gravadas = 0;
        let exoneradas = 0;
        
        if (tipoOperacion.value === 'con_igv') {
            // CON IGV: el monto ingresado incluye IGV
            total = monto;
            subtotal = Math.round((total / 1.18) * 100) / 100;
            igv = Math.round((total - subtotal) * 100) / 100;
            gravadas = subtotal;
            exoneradas = 0;
        } else {
            // SIN IGV: el monto es la base sin impuesto
            subtotal = monto;
            igv = 0;
            total = monto;
            gravadas = 0;
            exoneradas = monto;
        }
        
        // Actualizar preview visual
        document.getElementById('preview_subtotal').textContent = 'S/. ' + subtotal.toFixed(2);
        document.getElementById('preview_igv').textContent = 'S/. ' + igv.toFixed(2);
        document.getElementById('preview_total').textContent = 'S/. ' + total.toFixed(2);
        
        // Actualizar campos hidden que se enviarán al servidor
        document.getElementById('txt_total_gravadas_calc').value = gravadas.toFixed(2);
        document.getElementById('txt_total_exoneradas_calc').value = exoneradas.toFixed(2);
        document.getElementById('txt_igv_comprobante_calc').value = igv.toFixed(2);
        document.getElementById('txt_total_comprobante_calc').value = total.toFixed(2);
        
        console.log('✅ Totales recalculados:', {
            tipo: tipoOperacion.value,
            subtotal, igv, total, gravadas, exoneradas
        });
    }

    // Ejecutar cálculo cuando cambie el monto o tipo de operación
    document.addEventListener('DOMContentLoaded', function() {
        const montoInput = document.getElementById('monto');
        const tipoOperacion = document.getElementById('tipo_operacion_factura');
        
        if (montoInput) {
            montoInput.addEventListener('input', recalcularTotalesFactura);
        }
        
        if (tipoOperacion) {
            tipoOperacion.addEventListener('change', recalcularTotalesFactura);
        }
    });
    // ==================================================================================
    // ✅ FUNCIONES PARA NOTAS DE CRÉDITO Y DÉBITO
    // ==================================================================================
    function abrirModalNotaCredito(comprobanteId, numeroComprobante, montoOriginal) {
        console.log('📝 Abriendo modal Nota de Crédito:', comprobanteId, numeroComprobante, montoOriginal);
        
        document.getElementById('comprobante_id_nc').value = comprobanteId;
        document.getElementById('info_comprobante_nc').textContent = numeroComprobante;
        document.getElementById('monto_original_nc').value = montoOriginal;
        document.getElementById('monto_ref_nc').textContent = parseFloat(montoOriginal).toFixed(2);
        document.getElementById('monto_nc').value = fmtMiles(parseFloat(montoOriginal));
        document.getElementById('monto_nc').max = montoOriginal;
        
        // Limpiar campos
        document.getElementById('motivo_nc').value = '';
        document.getElementById('descripcion_nc').value = '';
        
        const modal = new bootstrap.Modal(document.getElementById('modalNotaCredito'));
        modal.show();
    }

    function abrirModalNotaDebito(comprobanteId, numeroComprobante, montoOriginal) {
        console.log('📝 Abriendo modal Nota de Débito:', comprobanteId, numeroComprobante, montoOriginal);
        
        document.getElementById('comprobante_id_nd').value = comprobanteId;
        document.getElementById('info_comprobante_nd').textContent = numeroComprobante;
        document.getElementById('monto_original_nd').value = montoOriginal;
        document.getElementById('monto_ref_nd').textContent = parseFloat(montoOriginal).toFixed(2);
        
        // Limpiar campos
        document.getElementById('motivo_nd').value = '';
        document.getElementById('monto_nd').value = '';
        document.getElementById('descripcion_nd').value = '';
        
        const modal = new bootstrap.Modal(document.getElementById('modalNotaDebito'));
        modal.show();
    }
    // ==================================================================================
    // ✅ FUNCIÓN PARA CONFIRMAR Y ELIMINAR PAGO
    // ==================================================================================
    function confirmarEliminarPago(pagoId, numeroComprobante, monto) {
        console.log('🗑️ Solicitando eliminar pago:', pagoId, numeroComprobante, monto);
        
        const confirmacion = confirm(
            '⚠️ ¿ESTÁ SEGURO DE ELIMINAR ESTE PAGO?\n\n' +
            'Comprobante: ' + numeroComprobante + '\n' +
            'Monto: S/. ' + parseFloat(monto).toFixed(2) + '\n\n' +
            '⚠️ ESTA ACCIÓN:\n' +
            '• Eliminará el pago del sistema\n' +
            '• Eliminará el comprobante asociado\n' +
            '• Devolverá el monto al saldo pendiente\n' +
            '• NO SE PUEDE DESHACER\n\n' +
            '¿Desea continuar?'
        );
        
        if (!confirmacion) {
            console.log('❌ Eliminación cancelada por el usuario');
            return false;
        }
        
        // Segunda confirmación de seguridad
        const confirmacionFinal = confirm(
            '🔴 CONFIRMACIÓN FINAL\n\n' +
            'Está a punto de eliminar permanentemente este pago.\n\n' +
            '¿Está COMPLETAMENTE seguro?'
        );
        
        if (!confirmacionFinal) {
            console.log('❌ Eliminación cancelada en confirmación final');
            return false;
        }
        
        // Crear y enviar formulario
        const form = document.createElement('form');
        form.method = 'POST';
        form.action = '';
        
        const inputPagoId = document.createElement('input');
        inputPagoId.type = 'hidden';
        inputPagoId.name = 'pago_id_eliminar';
        inputPagoId.value = pagoId;
        
        const inputEliminar = document.createElement('input');
        inputEliminar.type = 'hidden';
        inputEliminar.name = 'eliminar_pago';
        inputEliminar.value = '1';
        
        form.appendChild(inputPagoId);
        form.appendChild(inputEliminar);
        document.body.appendChild(form);
        
        console.log('✅ Enviando formulario de eliminación...');
        form.submit();
    }

    // Validación de formularios de notas
    document.addEventListener('DOMContentLoaded', function() {
        const formNC = document.getElementById('formNotaCredito');
        const formND = document.getElementById('formNotaDebito');
        
        if (formNC) {
            formNC.addEventListener('submit', function(e) {
                const monto = parseMiles(document.getElementById('monto_nc').value);
                const montoOriginal = parseFloat(document.getElementById('monto_original_nc').value);
                
                if (monto <= 0) {
                    e.preventDefault();
                    alert('⚠️ El monto debe ser mayor a cero');
                    return false;
                }
                
                if (monto > montoOriginal) {
                    e.preventDefault();
                    alert('⚠️ El monto de la nota de crédito no puede ser mayor al monto original');
                    return false;
                }
                
                if (!confirm('¿Está seguro de emitir esta Nota de Crédito?\n\nMonto: S/. ' + monto.toFixed(2))) {
                    e.preventDefault();
                    return false;
                }
            });
        }
        
        if (formND) {
            formND.addEventListener('submit', function(e) {
                const monto = parseMiles(document.getElementById('monto_nd').value);
                
                if (monto <= 0) {
                    e.preventDefault();
                    alert('⚠️ El monto debe ser mayor a cero');
                    return false;
                }
                
                if (!confirm('¿Está seguro de emitir esta Nota de Débito?\n\nMonto: S/. ' + monto.toFixed(2))) {
                    e.preventDefault();
                    return false;
                }
            });
        }
    });
    // ✅ FUNCIÓN PARA CARGAR EL ÚLTIMO PAGO
    function cargarUltimoPago(clienteId, nombreCliente) {
        console.log('🔍 Buscando último pago del cliente:', clienteId);
        
        fetch(`?obtener_ultimo_pago=1&id=${clienteId}`)
            .then(response => response.json())
            .then(data => {
                if (data.success && data.pago) {
                    const pago = data.pago;
                    
                    editarPagoHistorial(
                        pago.id,
                        pago.fecha_pago,
                        pago.monto,
                        nombreCliente,
                        pago.notas || ''
                    );
                    
                    console.log('✅ Último pago cargado:', pago);
                } else {
                    alert('❌ No se encontró ningún pago para este cliente');
                }
            })
            .catch(error => {
                console.error('❌ Error:', error);
                alert('Error al cargar el pago');
            });
    }
    </script>

    <!-- Modal Subir Comprobante Manual -->
    <div class="modal fade" id="modalSubirComprobante" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title"><i class="bi bi-upload"></i> Subir Comprobante</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="" enctype="multipart/form-data" id="formSubirComprobante">
                    <div class="modal-body">
                        <input type="hidden" name="pago_id_comp" id="input_pago_id_comp">
                        <div class="mb-3">
                            <label class="form-label">Archivos (JPG, PNG, WEBP o PDF) — puedes seleccionar varios</label>
                            <input type="file" class="form-control" name="archivo_comp[]" id="archivo_comp_input" accept=".jpg,.jpeg,.png,.webp,.pdf" multiple required>
                        </div>
                        <div class="alert alert-info py-2 mb-0">
                            <small>El archivo se asociará a este pago y estará disponible para descarga en el historial.</small>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" name="subir_comprobante_pago" class="btn btn-primary">
                            <i class="bi bi-upload"></i> Subir
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
    function editarPagoHistorial(pagoId, fecha, monto, nombreCliente, notas) {
        document.getElementById('pago_id_editar').value = pagoId;
        document.getElementById('edit_fecha_pago').value = fecha;
        document.getElementById('edit_monto_pago').value = monto;
        var infoEl = document.getElementById('info_cliente_pago');
        if (infoEl) infoEl.textContent = nombreCliente + ' (Pago #' + pagoId + ')';

        var notasStr = notas || '';
        var esAmort  = notasStr.indexOf('AMORTIZACIÓN DE CAPITAL') !== -1;
        var divAmort = document.getElementById('div_notas_amort_info');
        var hintAmort = document.getElementById('hint_notas_amort');
        var textarea = document.getElementById('edit_notas_pago');

        if (esAmort) {
            var preview = document.getElementById('amort_preview');
            var parteEstructurada = notasStr.split(/\n\s*Nota\s*:/)[0];
            if (preview) preview.textContent = parteEstructurada.trim();
            if (divAmort)  divAmort.style.display  = '';
            if (hintAmort) hintAmort.style.display = '';
            var matchNota = notasStr.match(/Nota\s*:\s*(.+)/);
            textarea.value = matchNota ? matchNota[1].trim() : '';
            textarea.placeholder = 'Nota adicional (opcional)...';
        } else {
            if (divAmort)  divAmort.style.display  = 'none';
            if (hintAmort) hintAmort.style.display = 'none';
            textarea.value = notasStr;
            textarea.placeholder = 'Observaciones del pago...';
        }

        new bootstrap.Modal(document.getElementById('modalEditarPago')).show();
    }
    function abrirSubirComprobante(pagoId) {
        document.getElementById('input_pago_id_comp').value = pagoId;
        new bootstrap.Modal(document.getElementById('modalSubirComprobante')).show();
    }
    </script>

    </body>
    </html>
    <?php
    // ✅ CERRAR CONEXIÓN AL FINAL DE TODO
    if (isset($conn) && $conn instanceof mysqli) {
        $conn->close();
    }
    ?>