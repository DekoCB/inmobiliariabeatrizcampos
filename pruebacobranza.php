<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
// Configuración de la conexión a la base de datos
$servername = "localhost";
$username = "u188616411_prueba";
$password = "AHJB231S-a";
$dbname = "u188616411_prueba";
// Crear conexión (usando el puerto por defecto)
$conn = new mysqli($servername, $username, $password, $dbname);

// Verificar conexión
if ($conn->connect_error) {
    die("Error de conexión: " . $conn->connect_error);
}

// Establecer charset
$conn->set_charset("utf8");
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

// Verificar si el campo DNI tiene un índice en la tabla clientes
$indexExists = false;
if ($tableClientes->num_rows > 0) {
    $checkIndex = $conn->query("SHOW INDEX FROM clientes WHERE Column_name = 'dni'");
    if ($checkIndex->num_rows == 0) {
        // Crear un índice en la columna DNI si no existe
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
        // Añadir el campo precio_restante
        $conn->query("ALTER TABLE clientes ADD COLUMN precio_restante DECIMAL(10,2) DEFAULT NULL");
        
        // Inicializar precio_restante con precio_lote para todos los clientes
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

function generarCronograma($clienteDni, $numeroCuotas, $montoTotal, $fechaInicio, $conn) {
    // Primero eliminamos cualquier cronograma existente para este cliente
    $eliminarCronograma = $conn->prepare("DELETE FROM cronograma_pagos WHERE cliente_dni = ?");
    $eliminarCronograma->bind_param("s", $clienteDni);
    $eliminarCronograma->execute();
    $eliminarCronograma->close();
    
    // Calcular monto de cada cuota (redondeado a 2 decimales)
    $montoPorCuota = round($montoTotal / $numeroCuotas, 2);
    
    // Insertar las cuotas en el cronograma
    $fechaActual = new DateTime($fechaInicio);
    
    for ($i = 1; $i <= $numeroCuotas; $i++) {
        // Si no es la primera cuota, avanzamos un mes
        if ($i > 1) {
            $fechaActual->modify('+1 month');
        }
        
        $fechaVencimiento = $fechaActual->format('Y-m-d');
        
        $insertarCuota = $conn->prepare("INSERT INTO cronograma_pagos (cliente_dni, fecha_vencimiento, numero_cuota, monto, estado) VALUES (?, ?, ?, ?, 'pendiente')");
        $insertarCuota->bind_param("ssid", $clienteDni, $fechaVencimiento, $i, $montoPorCuota);
        $insertarCuota->execute();
        $insertarCuota->close();
    }
    
    // Actualizar el número de cuotas en la tabla clientes

    return true;
}   

// Verificar y añadir el campo numero_cuotas si no existe
if ($tableClientes->num_rows > 0) {
    $checkColumn = $conn->query("SHOW COLUMNS FROM clientes LIKE 'numero_cuotas'");
    if ($checkColumn->num_rows == 0) {
        // Añadir el campo numero_cuotas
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
        INDEX (cliente_dni),
        FOREIGN KEY (cliente_dni) REFERENCES clientes(dni)
    )";
    
    if ($conn->query($sqlCrearTablaCronograma) === TRUE) {
        $mensaje .= "Tabla de cronograma creada correctamente. ";
    } else {
        // Si hay error, intentamos crear sin restricción de clave foránea
        $sqlSinFK = "CREATE TABLE cronograma_pagos (
            id INT(11) AUTO_INCREMENT PRIMARY KEY,
            cliente_dni VARCHAR(20) NOT NULL,
            fecha_vencimiento DATE NOT NULL,
            numero_cuota INT NOT NULL,
            monto DECIMAL(10,2) NOT NULL,
            estado VARCHAR(50) DEFAULT 'pendiente',
            INDEX (cliente_dni)
        )";
        
        if ($conn->query($sqlSinFK) === TRUE) {
            $mensaje .= "Tabla de cronograma creada sin restricción de clave foránea. ";
        } else {
            $error = "Error al crear la tabla de cronograma: " . $conn->error;
        }
    }
}

// Verificar si la tabla de pagos existe, si no, crearla
if ($tablePagos->num_rows == 0) {
    // Primero verificamos el tipo de dato de la columna DNI en la tabla clientes
    $columnTypeQuery = $conn->query("SHOW COLUMNS FROM clientes WHERE Field = 'dni'");
    $columnInfo = $columnTypeQuery->fetch_assoc();
    $dniColumnType = $columnInfo['Type'];
    
    // Crear la tabla de pagos con el mismo tipo de dato para la columna cliente_dni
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
        // Si aún hay error, intentamos crear la tabla sin la restricción de clave foránea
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
    // Verificar y añadir los campos es_pago_inicial y es_reserva si no existen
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
}

// CORRECCIÓN: Obtener todos los clientes (sin usar DISTINCT)
$todosLosClientes = [];
if ($tableClientes->num_rows > 0) {
    // Usamos GROUP BY id para evitar duplicados en la visualización
    $sql = "SELECT * FROM clientes GROUP BY id ORDER BY apellidos ASC";
    $resultClientes = $conn->query($sql);
    
    if ($resultClientes !== false) {
        while ($cliente = $resultClientes->fetch_assoc()) {
            // Guardar clientes usando ID como identificador único
            $todosLosClientes[] = $cliente;
        }
    }
}


// Procesar búsqueda de cliente por DNI
$mostrarSelectorLotes = false;
$multipleLotes = [];

// Procesar búsqueda de cliente por DNI - CORRECCIÓN
if (isset($_POST['buscar_dni'])) {
    $dni_busqueda = mysqli_real_escape_string($conn, $_POST['dni_busqueda']);
    
    // Modificar la consulta para verificar existencia del cliente
    $stmt = $conn->prepare("SELECT * FROM clientes WHERE dni = ?");
    
    if ($stmt === false) {
        $error = "Error al preparar la consulta: " . $conn->error;
    } else {
        $stmt->bind_param("s", $dni_busqueda);
        $stmt->execute();
        $resultado = $stmt->get_result();
        
        if ($resultado->num_rows > 0) {
            // Crear un array para almacenar todos los lotes del cliente
            $lotesCliente = [];
            while($row = $resultado->fetch_assoc()) {
                $lotesCliente[] = $row;
            }
            
            // Si hay múltiples lotes, mostrar un selector
            if (count($lotesCliente) > 1) {
                $clienteEncontrado = null; // No seleccionamos ninguno automáticamente
                $mostrarFormulario = false; // No mostramos el formulario hasta que se seleccione un lote
                
                // Configuramos una variable para mostrar el selector de lotes
                $mostrarSelectorLotes = true;
                $multipleLotes = $lotesCliente;
            } else {
                // Si solo hay un lote, lo seleccionamos directamente
                $clienteEncontrado = $lotesCliente[0];
                $mostrarFormulario = true;
                $mostrarSelectorLotes = false;
            }
        } else {
            $error = "No se encontró ningún cliente con el DNI: " . $dni_busqueda;
        }
        
        $stmt->close();
    }
    
    // Asegurarse de que la pestaña activa sea 'registro'
    $activeTab = 'registro';
} 

// Nueva sección para manejar la selección de lote específico
if (isset($_POST['seleccionar_lote']) && isset($_POST['cliente_id'])) {
    $cliente_id = intval($_POST['cliente_id']);
    
    // Buscar el cliente por ID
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
            $mostrarSelectorLotes = false; // Ya no necesitamos mostrar el selector
        } else {
            $error = "No se encontró el cliente seleccionado.";
        }
        
        $stmt->close();
    }
    
    $activeTab = 'registro';
}

// Procesar registro de pago - CORREGIDO
if (isset($_POST['registrar_pago']) && $tableClientes->num_rows > 0 && $tablePagos->num_rows > 0) {
    $cliente_dni = mysqli_real_escape_string($conn, $_POST['cliente_dni']);
    $cliente_lote_id = isset($_POST['cliente_lote_id']) ? intval($_POST['cliente_lote_id']) : 0;
    $fecha_pago = mysqli_real_escape_string($conn, $_POST['fecha_pago']);
    // Calcular automáticamente las fechas de inicio y final
    $fecha_inicio = $fecha_pago; // La fecha de inicio es la misma que la fecha de pago
    $fecha_obj = new DateTime($fecha_pago);
    $fecha_obj->modify('+1 month');
    $fecha_final = $fecha_obj->format('Y-m-d'); // La fecha final es un mes después
    
    // Asegurarnos de que el monto se capture correctamente como un float
    $monto = isset($_POST['monto']) ? floatval($_POST['monto']) : 0;
    
    // Permitir montos de 0 en casos específicos
    $estado = mysqli_real_escape_string($conn, $_POST['estado']);
    $pago_inicial = isset($_POST['pago_inicial']) ? floatval($_POST['pago_inicial']) : 0;
    $monto_reserva = isset($_POST['monto_reserva']) ? floatval($_POST['monto_reserva']) : 0;
    
    $permitir_monto_cero = ($estado == "contado" || 
                           ($estado == "financiado" && $pago_inicial > 0) || 
                           ($estado == "reservado" && $monto_reserva > 0));
    
    if ($monto <= 0 && !$permitir_monto_cero) {
        $error = "Por favor ingrese un monto válido mayor a cero.";
    } else {
        $notas = isset($_POST['notas']) ? mysqli_real_escape_string($conn, $_POST['notas']) : '';
        $numero_cuotas = isset($_POST['numero_cuotas']) ? intval($_POST['numero_cuotas']) : 12;
        $tasa_interes_post  = isset($_POST['tasa_interes']) ? floatval($_POST['tasa_interes']) : null;
        $plazo_meses_post   = isset($_POST['plazo_meses'])  ? intval($_POST['plazo_meses'])   : null;
        
        // Verificar que el cliente existe y obtener datos del lote específico
        if ($cliente_lote_id > 0) {
            // Si tenemos un ID de lote específico, usamos ese
            $checkCliente = $conn->prepare("SELECT * FROM clientes WHERE id = ? LIMIT 1");
            $checkCliente->bind_param("i", $cliente_lote_id);
        } else {
            // Si no tenemos ID de lote, buscamos por DNI (comportamiento anterior)
            $checkCliente = $conn->prepare("SELECT * FROM clientes WHERE dni = ? LIMIT 1");
            $checkCliente->bind_param("s", $cliente_dni);
        }
        
        $checkCliente->execute();
        $resultadoCliente = $checkCliente->get_result();
        
        // Si no hay cliente, mostrar error
        if ($resultadoCliente->num_rows == 0) {
            $error = "No se encontró el lote seleccionado.";
            $checkCliente->close();
        } else {
            $clienteData = $resultadoCliente->fetch_assoc();
            $cliente_dni = $clienteData['dni']; // Asegurarnos de usar el DNI correcto
            $cliente_lote_id = $clienteData['id']; // ID del lote específico
            
            $es_pago_inicial = 0;
            $es_reserva = 0;

            // Definir cuánto se sumará al total pagado del cliente
            $montoEfectivo = $monto; 

            // Usar el valor del monto del formulario como cuota mensual
            $montoCuotaRegular = $monto;

            // Verificar el estado actual del cliente y el estado deseado para manejar la transición
            $estadoActual = $clienteData['estado'];
            $estadoNuevo = $estado; // Iniciamos con el estado seleccionado en el formulario
            
            // Procesar las notas y montos según el estado
            // Si es financiado con pago inicial
            if ($estadoNuevo == "financiado" && $pago_inicial > 0) {
                $notas = "Pago inicial: S/. " . number_format($pago_inicial, 2) . ". " . $notas;
                $es_pago_inicial = 1;
                $montoEfectivo = $pago_inicial;
                $monto = $pago_inicial;
                $montoCuotaRegular = $monto;
            }

            // Si es reservado con monto de reserva
            if ($estadoNuevo == "reservado" && $monto_reserva > 0) {
                $notas = "Monto de reserva: S/. " . number_format($monto_reserva, 2) . ". " . $notas;
                $es_reserva = 1;
                $montoEfectivo = $monto_reserva;
                $monto = $monto_reserva;
                $montoCuotaRegular = $monto;
            }
            
            // Calcular el nuevo total pagado 
            $nuevoTotalPagado = $clienteData['total_pagado'] + $montoEfectivo;
            $nuevoRestante = max(0, $clienteData['precio_lote'] - $nuevoTotalPagado);
            
            // Actualizar el estado en función del nuevo total pagado
            if ($nuevoTotalPagado >= $clienteData['precio_lote']) {
                $estadoNuevo = 'pagado';
            }
            
            // Si el estado actual es reservado y el nuevo estado es financiado, 
            // agregar una nota indicando la transición
             if ($cambioDeReservadoAFinanciado) {
    $notas = "Cambio de estado: Reservado a Financiado. " . $notas;
}

            // Si es al contado, cambiamos a pagado y ajustamos los montos
            if ($estadoNuevo == "contado") {
                $estadoNuevo = "pagado";
                $notas = "Pago al contado. " . $notas;
                
                // Si es pago al contado, establecer el monto para el total pagado
                if ($monto == 0) {
                    $montoEfectivo = $clienteData['precio_lote'];
                } else {
                    $montoEfectivo = $monto;
                }
                
                // Recalcular el total pagado con el nuevo monto
                $nuevoTotalPagado = $clienteData['total_pagado'] + $montoEfectivo;
                $nuevoRestante = max(0, $clienteData['precio_lote'] - $nuevoTotalPagado);
                
                $montoCuotaRegular = $monto > 0 ? $monto : $clienteData['precio_lote'];
            }
            
            // Actualizar los datos del lote específico
            $cuotaFormulario = isset($_POST['monto']) ? floatval($_POST['monto']) : 0;
            
            // IMPORTANTE: Actualizar correctamente el estado en la base de datos
            $updateCliente = $conn->prepare("UPDATE clientes SET total_pagado = ?, precio_restante = ?, cuota_mensual = ?, estado = ? WHERE id = ?");
            $updateCliente->bind_param("dddsi", $nuevoTotalPagado, $nuevoRestante, $cuotaFormulario, $estadoNuevo, $cliente_lote_id);
            
            if (!$updateCliente->execute()) {
                $error = "Error al actualizar el estado: " . $updateCliente->error;
                // Loguear o mostrar el error
            }
            $updateCliente->close();

            // Preparar el valor real a guardar en la tabla de pagos
            $montoPagoTabla = $monto;
            if ($es_pago_inicial) {
                $montoPagoTabla = $pago_inicial;
            } else if ($es_reserva) {
                $montoPagoTabla = $monto_reserva;
            }
            
            // Insertar el pago con el ID del lote específico
            $stmtPago = $conn->prepare("INSERT INTO pagos (cliente_dni, cliente_lote_id, fecha_pago, fecha_inicio, fecha_final, monto, estado, notas, es_pago_inicial, es_reserva) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");

            if ($stmtPago === false) {
                $error = "Error al preparar la consulta de inserción: " . $conn->error;
            } else {
                // IMPORTANTE: Usamos $estadoNuevo en lugar de $estado para mantener consistencia
                $stmtPago->bind_param("sisssdssii", $cliente_dni, $cliente_lote_id, $fecha_pago, $fecha_inicio, $fecha_final, $montoPagoTabla, $estadoNuevo, $notas, $es_pago_inicial, $es_reserva);
                
                if ($stmtPago->execute()) {
                    $mensaje = "Pago registrado con éxito";
                    $pagoRegistrado = true;
                    
                    // Si es financiado, generar cronograma
                    if ($estadoNuevo == "financiado" && $numero_cuotas > 0) {
                        // Calcular el monto total para el cronograma (precio del lote menos el pago inicial)
                        $montoTotalCronograma = $clienteData['precio_lote'] - $pago_inicial;
                        
                        // Si estaba reservado y ahora es financiado, tenemos que restar también lo pagado en reserva
                        if ($estadoActual == "reservado") {
                            // Obtener el monto de la reserva previamente pagada
                            $stmtReserva = $conn->prepare("SELECT SUM(monto) as total_reserva FROM pagos WHERE cliente_lote_id = ? AND es_reserva = 1");
                            $stmtReserva->bind_param("i", $cliente_lote_id);
                            $stmtReserva->execute();
                            $resultReserva = $stmtReserva->get_result();
                            
                            if ($row = $resultReserva->fetch_assoc()) {
                                $montoReserva = floatval($row['total_reserva']);
                                $montoTotalCronograma -= $montoReserva;
                            }
                            
                            $stmtReserva->close();
                        }
                        
                        // Actualizar el número de cuotas en la tabla clientes
                        $updateCuotas = $conn->prepare("UPDATE clientes SET numero_cuotas = ? WHERE id = ?");
                        $updateCuotas->bind_param("ii", $numero_cuotas, $cliente_lote_id);
                        $updateCuotas->execute();
                        $updateCuotas->close();
                        
                        generarCronograma(
                            $cliente_dni,
                            $numero_cuotas,
                            $montoTotalCronograma,
                            $fecha_inicio,
                            $conn
                        );
                    }
                } else {
                    $error = "Error al registrar el pago: " . $stmtPago->error;
                }
                
                $stmtPago->close();
            }
            
            $checkCliente->close();
        }
    }
}

// Si se registró un pago, recargar los datos
    // PRG: Redirigir después de pago exitoso para evitar duplicado al recargar
    if ($pagoRegistrado && !empty($mensaje)) {
        $_SESSION['pago_registrado_msg'] = $mensaje;
        $redirect_url = $_SERVER['PHP_SELF'] . '?tab=' . urlencode($activeTab);
        if (!empty($_GET['cliente_id'])) $redirect_url .= '&cliente_id=' . intval($_GET['cliente_id']);
        header("Location: " . $redirect_url);
        exit();
    }


if ($pagoRegistrado) {
    // Actualizar correctamente la lista de todos los clientes
    $todosLosClientes = [];
    $stmtTodosClientes = $conn->prepare("SELECT * FROM clientes ORDER BY apellidos ASC, dni ASC, id ASC");
    
    if ($stmtTodosClientes === false) {
        $error = "Error al preparar la consulta: " . $conn->error;
    } else {
        $stmtTodosClientes->execute();
        $result = $stmtTodosClientes->get_result();
        
        // Limpiar el array antes de llenarlo
        $todosLosClientes = [];
        
        while ($cliente = $result->fetch_assoc()) {
            // Usar ID como clave para evitar duplicados
            $todosLosClientes[$cliente['id']] = $cliente;
        }
        
        // Convertir de vuelta a array indexado
        $todosLosClientes = array_values($todosLosClientes);
        
        $stmtTodosClientes->close();
    }
    
    // Buscar el cliente específico si tenemos su ID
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
    // Si no tenemos ID pero sí DNI, buscar por DNI (mostrará el primero)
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
// Obtener historial de pagos si hay un cliente seleccionado
$historialPagos = [];
if ($mostrarFormulario && $clienteEncontrado) {
    // Usar DISTINCT para evitar registros duplicados
    // y cliente_lote_id para obtener pagos específicos de ese lote
    $stmtHistorial = $conn->prepare("
        SELECT id, cliente_dni, cliente_lote_id, fecha_pago, fecha_inicio, 
               fecha_final, monto, estado, notas, fecha_registro, es_pago_inicial, es_reserva 
        FROM pagos 
        WHERE cliente_lote_id = ? 
        ORDER BY id DESC
    ");
    
     if ($stmtHistorial) {
        $stmtHistorial->bind_param("i", $clienteEncontrado['id']); // Usar el ID del lote específico
        $stmtHistorial->execute();
        $resultadoHistorial = $stmtHistorial->get_result();
        
        // Limpiar el array antes de poblarlo para evitar datos antiguos
        $historialPagos = [];
        
        while ($pago = $resultadoHistorial->fetch_assoc()) {
            $historialPagos[] = $pago;
        }
        
        $stmtHistorial->close();
    }
}
$ultimasCuotasPorCliente = [];

// CORRECCIÓN: Obtener status de último pago para cada cliente sin usar asociativo y separando pagos iniciales
if (count($todosLosClientes) > 0 && $tablePagos->num_rows > 0) {
    foreach ($todosLosClientes as &$cliente) {
        // Verificar si existe el campo cuota_mensual en la tabla clientes, si no, añadirlo
        $checkCuotaMensualColumn = $conn->query("SHOW COLUMNS FROM clientes LIKE 'cuota_mensual'");
        if ($checkCuotaMensualColumn->num_rows == 0) {
            $conn->query("ALTER TABLE clientes ADD COLUMN cuota_mensual DECIMAL(10,2) DEFAULT 0");
        }
        
        // IMPORTANTE: Usar el estado actual de la base de datos
        // Esto permitirá que la visualización se actualice correctamente
        $cliente['ultimo_estado'] = $cliente['estado'];
        
        // Obtener último pago para este lote específico
        $stmtUltimoPago = $conn->prepare("
            SELECT estado, fecha_pago, fecha_final, notas FROM pagos 
            WHERE cliente_lote_id = ? 
            ORDER BY fecha_pago DESC, id DESC LIMIT 1
        ");
        
        $stmtUltimoPago->bind_param("i", $cliente['id']);
        $stmtUltimoPago->execute();
        $resultUltimoPago = $stmtUltimoPago->get_result();
        
        if ($resultUltimoPago->num_rows > 0) {
            $ultimoPago = $resultUltimoPago->fetch_assoc();
            
            // Usar el estado del último pago para actualizar el último estado del cliente
            $cliente['ultimo_estado'] = $ultimoPago['estado'];
            $cliente['ultima_fecha_pago'] = $ultimoPago['fecha_pago'];
            $cliente['fecha_final'] = $ultimoPago['fecha_final'];
            $cliente['notas'] = $ultimoPago['notas']; // Añadir notas para mostrar información de pagos
            
            // Verificar si el pago está vencido
            $fechaFinal = new DateTime($ultimoPago['fecha_final']);
            $hoy = new DateTime();
            $cliente['vencido'] = ($ultimoPago['estado'] != 'pagado' && $fechaFinal < $hoy);
            
        } else {
            // Verificar si el cliente está en estado "contado" o "pagado" directamente
            if ($cliente['estado'] == 'contado' || $cliente['estado'] == 'pagado') {
                $cliente['ultimo_estado'] = 'pagado';
                $cliente['ultima_fecha_pago'] = $cliente['fecha_registro']; // Usar fecha de registro como fecha de pago
                $cliente['fecha_final'] = date('Y-m-d', strtotime($cliente['fecha_registro'] . ' +1 year'));
                $cliente['notas'] = 'Pago al contado'; // Esto es clave para mostrar "Pagado al contado"
                $cliente['vencido'] = false;
                
                // Si no hay cuota mensual establecida para pagos al contado, usar precio_lote
                if (!isset($cliente['cuota_mensual']) || $cliente['cuota_mensual'] == 0) {
                    $cliente['cuota_mensual'] = $cliente['precio_lote'];
                    
                    // Actualizar en la base de datos si está pagado al contado pero no tiene cuota mensual
                    $updateCuotaContado = $conn->prepare("UPDATE clientes SET cuota_mensual = ? WHERE id = ? AND cuota_mensual = 0");
                    $updateCuotaContado->bind_param("di", $cliente['precio_lote'], $cliente['id']);
                    $updateCuotaContado->execute();
                    $updateCuotaContado->close();
                }
            } else {
                $cliente['ultima_fecha_pago'] = '-';
                $cliente['vencido'] = false;
                $cliente['notas'] = '';
                
                // Si no hay cuota mensual establecida, mantener el valor actual
                if (!isset($cliente['cuota_mensual'])) {
                    $cliente['cuota_mensual'] = 0;
                }
            }
        }
        
        $stmtUltimoPago->close();
    }
}
// Obtener pagos vencidos y pendientes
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
    // Verificar si existe un pago idéntico en las últimas 24 horas
    // para evitar duplicaciones accidentales por doble clic o refresco de página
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
        // Ya existe un pago idéntico reciente, no lo registramos de nuevo
        $checkDuplicado->close();
        return ["success" => false, "error" => "Ya se registró un pago idéntico recientemente."];
    }
    
    $checkDuplicado->close();
    
    // No hay duplicado, podemos insertar el pago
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

// Cerrar la conexión a la base de datos al final del script
$conn->close();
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
                /* Main Styles */
        /* Modern Payment System Styles - Enhanced Version */

/* Estilos base y reset */
       :root {
            --primary: #4361ee;
            --primary-light: #4895ef;
            --primary-dark: #3f37c9;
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
            --color-primario: #2563eb;
      --color-secundario: #6366f1;
      --color-acento: #8b5cf6;
      --color-hover: rgba(37, 99, 235, 0.08);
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
      height: 38px;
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
    </style>
</head>
<body>
<header class="exquisito_header" id="header_principal">
    <div class="divino_contenedor">
      <nav class="lujoso_navbar">
        <a href="loginguindales.php" class="brillante_logo">
          <!-- Aquí puedes poner tu logo. Usa una imagen real o este placeholder -->
          <img src="LOGO-LEON.png" alt="Tu Logo" class="logo_imagen" id="logo_img">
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
              <a href="pruebadash.php" class="encantador_enlace ">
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
  <a href="pruebalotes.php" class="encantador_enlace "  >
    <svg class="icono_elegante" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
      <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path>
      <circle cx="12" cy="10" r="3"></circle>
    </svg>
     Lotes
  </a>
</li>
            <li class="distinguido_item">
              <a href="pruebaclientes.php" class="encantador_enlace  ">
              <svg class="icono_elegante" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
        <circle cx="12" cy="7" r="4"></circle>
      </svg>
                Clientes
              </a>
            </li>


            <li class="distinguido_item">
              <a href="pruebacobranza.php" class="encantador_enlace activo">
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
              <a href="pruebaingresos.php" class="encantador_enlace">
              <svg class="icono_elegante" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <line x1="12" y1="19" x2="12" y2="5"></line>
        <polyline points="5 12 12 5 19 12"></polyline>
      </svg>
                Ingreso
              </a>
            </li>
            <li class="distinguido_item">
              <a href="pruebaegresos.php" class="encantador_enlace">
              <svg class="icono_elegante" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <line x1="12" y1="5" x2="12" y2="19"></line>
        <polyline points="19 12 12 19 5 12"></polyline>
      </svg>
                Egreso
              </a>
            </li>
            <li class="distinguido_item">
              <a href="pruebaflujo_caja.php" class="encantador_enlace">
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
  <a href="pruebadocumento.php" class="encantador_enlace  ">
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
        <h1 class="text-center mb-4">Sistema de Cobranza</h1>
        
        <!-- Mostrar mensajes de error o éxito -->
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
        
        <!-- Pestañas de navegación -->
        <ul class="nav nav-tabs" id="myTab" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active" id="registro-tab" data-bs-toggle="tab" data-bs-target="#registro" type="button" role="tab" aria-controls="registro" aria-selected="true">Registro de Pagos</button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="resumen-tab" data-bs-toggle="tab" data-bs-target="#resumen" type="button" role="tab" aria-controls="resumen" aria-selected="false">Resumen de Clientes</button>
            </li>
        </ul>
        
        <div class="tab-content" id="myTabContent">
            <!-- Pestaña de Registro de Pagos -->
            <div class="tab-pane fade show active" id="registro" role="tabpanel" aria-labelledby="registro-tab">
                <!-- Búsqueda de cliente por DNI -->
                <div class="card mb-4">
                    <div class="card-header bg-primary text-white">
                        <h3 class="mb-0" style="color:white;">Buscar Cliente</h3>
                    </div>
                    <div class="card-body">
                        <form method="POST" action="">
                            <div class="row mb-3">
                                <div class="col-md-8">
                                    <label for="dni_busqueda" class="form-label">DNI del Cliente</label>
                                    <input type="text" class="form-control" id="dni_busqueda" name="dni_busqueda" required>
                                </div>
                                <div class="col-md-4 d-flex align-items-end">
                                    <button type="submit" name="buscar_dni" class="btn btn-primary w-100">Buscar</button>
                                    <label class="form-label">&nbsp;</label>
        <button type="button" class="btn btn-info form-control" onclick="verCronograma()">
            <i class="bi bi-calendar"></i> Ver Cronograma de Pagos
        </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
                <!-- Selector de lotes para clientes con múltiples propiedades -->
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
                                <td><?php echo $lote['manzana']; ?></td>
                                <td><?php echo $lote['lote']; ?></td>
                                <td>S/. <?php echo number_format($lote['precio_lote'], 2); ?></td>
                                <td><?php echo $lote['estado']; ?></td>
                                <td>S/. <?php echo number_format($lote['total_pagado'], 2); ?></td>
                                <td>
                                    <form method="POST" action="">
                                        <input type="hidden" name="cliente_id" value="<?php echo $lote['id']; ?>">
                                        <button type="submit" name="seleccionar_lote" class="btn btn-primary">
                                            <i class="bi bi-check-circle"></i> Seleccionar
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
<?php endif; ?>
                
                <!-- Información del cliente y registro de pago -->
              <!-- Información del cliente y registro de pago -->
<!-- Información del cliente y registro de pago -->
<?php if ($mostrarFormulario && $clienteEncontrado): ?>
    <div class="card mb-4">
        <div class="card-header bg-success text-white">
            <h3 class="mb-0">Datos del Cliente</h3>
        </div>
        <div class="card-body">
            <div class="row client-info">
                <div class="col-md-4">
                    <p><strong>Nombres:</strong> <?php echo $clienteEncontrado['nombres']; ?></p>
                    <p><strong>Apellidos:</strong> <?php echo $clienteEncontrado['apellidos']; ?></p>
                    <p><strong>DNI:</strong> <?php echo $clienteEncontrado['dni']; ?></p>
                </div>
                <div class="col-md-4">
                    <p><strong>Manzana:</strong> <?php echo $clienteEncontrado['manzana']; ?></p>
                    <p><strong>Lote:</strong> <?php echo $clienteEncontrado['lote']; ?></p>
                    <p><strong>Precio del Lote:</strong> S/. <?php echo number_format($clienteEncontrado['precio_lote'], 2); ?></p>
                </div>
                <div class="col-md-4">
                    <p><strong>Cuota Mensual:</strong> S/. <?php echo number_format($clienteEncontrado['cuota_mensual'], 2); ?></p>
                    <p><strong>Estado:</strong> <?php echo $clienteEncontrado['estado']; ?></p>
                    <p><strong>Asesor:</strong> <?php echo $clienteEncontrado['asesor']; ?></p>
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
                                        <div class="col-4"><div class="small text-muted">Total Lote</div><div class="fw-bold">S/. <?php echo number_format($__pl,2); ?></div></div>
                                        <div class="col-4"><div class="small text-muted">Pagado</div><div class="fw-bold text-success">S/. <?php echo number_format($__tp,2); ?></div></div>
                                        <div class="col-4"><div class="small text-muted">Restante</div><div class="fw-bold <?php echo $__res>0?'text-danger':'text-success'; ?>">S/. <?php echo number_format($__res,2); ?></div></div>
                                    </div>
                                    <div class="progress mt-2" style="height:10px;"><div class="progress-bar bg-success" style="width:<?php echo $__pct; ?>%"></div><div class="progress-bar bg-danger" style="width:<?php echo 100-$__pct; ?>%"></div></div>
                                    <div class="text-center mt-1"><small class="text-muted"><?php echo $__pct; ?>% pagado</small></div>
                                </div>
                            </div>
            </div>
            
            <!-- Mostrar siempre el formulario de pago, sin importar si hay pagos previos o no -->
            <h4 class="mt-4 mb-3">Registrar Pago</h4>
            <form method="POST" action="">
<input type="hidden" name="cliente_dni" value="<?php echo $clienteEncontrado['dni']; ?>">
    <input type="hidden" name="cliente_lote_id" value="<?php echo $clienteEncontrado['id']; ?>">                <!-- Reemplazar la parte donde está el selector de número de cuotas -->
                <div class="row mb-3">
                    <div class="col-md-4">
                        <label for="fecha_pago" class="form-label">Fecha de Pago</label>
                        <input type="date" class="form-control" id="fecha_pago" name="fecha_pago" value="<?php echo date('Y-m-d'); ?>" required>
                    </div>
                    
                    <div class="col-md-4">
                        <label for="monto" class="form-label">Cuota</label>
                         <input type="number" step="0.01" class="form-control" id="monto" name="monto" placeholder="Ingrese el monto" required>
                    </div>
                    
                    <div class="col-md-4">
                        <label for="estado" class="form-label">Estado</label>
                        <select class="form-select" id="estado" name="estado" onchange="mostrarCamposAdicionales()" required>
                            <option value="pagado">Pagado</option>
                                        <option value="amortizacion">💰 Amortización (Abono a Capital)</option>
       
                            <option value="financiado">Financiado</option>
                            <option value="contado">Al Contado</option>
                            <option value="reservado">Reservado</option>
                        </select>
                    </div>
                </div>

                <div class="row mb-3">
                    <div id="campo-interes" class="col-md-4" style="display:none;">
                                    <label class="form-label fw-bold text-info"><i class="fas fa-percent"></i> Financiamiento</label>
                                    <div class="input-group input-group-sm">
                                        <span class="input-group-text">Tasa %</span>
                                        <input type="number" step="0.01" min="0" max="100" class="form-control" id="tasa_interes_cob" name="tasa_interes"
                                            value="<?php echo htmlspecialchars($clienteEncontrado['tasa_interes'] ?? 0); ?>"
                                            oninput="calcularCuotaAutomatica()" placeholder="0.00">
                                        <span class="input-group-text">Plazo</span>
                                        <input type="number" min="1" max="360" class="form-control" id="plazo_meses_cob" name="plazo_meses"
                                            value="<?php echo htmlspecialchars($clienteEncontrado['plazo_meses'] ?? 12); ?>"
                                            oninput="calcularCuotaAutomatica()" placeholder="12">
                                        <span class="input-group-text">m</span>
                                    </div>
                                    <small class="text-muted">Cuota se calcula automáticamente</small>
                                </div>

                                <div id="campo-cuotas" class="col-md-4">
                        <label for="numero_cuotas_financiamiento" class="form-label">Número de Cuotas</label>
                        <select class="form-select" id="numero_cuotas_financiamiento" name="numero_cuotas">
                            <?php for ($i = 1; $i <= 24; $i++): ?>
                                <option value="<?php echo $i; ?>"><?php echo $i; ?> cuota<?php echo $i > 1 ? 's' : ''; ?></option>
                            <?php endfor; ?>
                        </select>
                    </div>
                    
                    <div id="campo-cronograma" class="col-md-4">
                        <label class="form-label">&nbsp;</label>
                        <button type="button" class="btn btn-info form-control" onclick="verCronograma()">
                            <i class="bi bi-calendar"></i> Ver Cronograma
                        </button>
                    </div>
                    
                    <div id="campo-inicial" class="col-md-4" style="display:none;">
                        <label for="pago_inicial" class="form-label">Pago Inicial</label>
                        <input type="number" step="0.01" class="form-control" id="pago_inicial" name="pago_inicial">
                    </div>
                    
                    <div id="campo-reserva" class="col-md-4" style="display:none;">
                        <label for="monto_reserva" class="form-label">Monto de Reserva</label>
                        <input type="number" step="0.01" class="form-control" id="monto_reserva" name="monto_reserva">
                    </div>
                    
                    <div class="col-md-4">
                        <label for="notas" class="form-label">Notas</label>
                        <input type="text" class="form-control" id="notas" name="notas">
                    </div>
                </div>

                <input type="hidden" id="cronograma_datos" name="cronograma_datos" value="">
                                
                <div class="d-grid gap-2">
                    <button type="submit" name="registrar_pago" class="btn btn-success">Registrar Pago</button>
                </div>
            </form>
        </div>
    </div>
                    <!-- Historial de pagos -->
                    <div class="card">
                        <div class="card-header bg-info text-white">
                            <h3 class="mb-0">Historial de Pagos</h3>
                        </div>
                        <div class="card-body">
                            <?php if (count($historialPagos) > 0): ?>
                                <div class="table-responsive">
                                    <table class="table table-striped table-hover">
                                        <thead>
                                            <tr>
                                                <th>Fecha de Pago</th>
                                                <th>Período</th>
                                                <th>Monto</th>
                                                <th>Estado</th>
                                                <th>Notas</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($historialPagos as $pago): ?>
                                                <tr>
                                                    <td><?php echo date('d/m/Y', strtotime($pago['fecha_pago'])); ?></td>
                                                    <td><?php echo date('d/m/Y', strtotime($pago['fecha_inicio'])); ?> - <?php echo date('d/m/Y', strtotime($pago['fecha_final'])); ?></td>
                                                    <td>S/. <?php echo number_format($pago['monto'], 2); ?></td>
                                                    <td>
    <?php if ($pago['estado'] == 'pagado'): ?>
        <span class="badge bg-success">Pagado</span>
    <?php elseif ($pago['estado'] == 'pendiente'): ?>
        <span class="badge bg-warning">Pendiente</span>
    <?php elseif ($pago['estado'] == 'financiado'): ?>
        <span class="badge bg-info">Financiado</span>
    <?php elseif ($pago['estado'] == 'reservado'): ?>
        <span class="badge bg-secondary">Reservado</span>
    <?php else: ?>
        <span class="badge bg-danger">Atrasado</span>
    <?php endif; ?>
</td>
                                                    <td><?php echo $pago['notas']; ?></td>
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
                <?php endif; ?>
            </div>
            <!-- Modal para mostrar el cronograma de pagos -->
<!-- Modal para mostrar el cronograma de pagos -->
<div class="modal fade" id="cronogramaModal" tabindex="-1" aria-labelledby="cronogramaModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-info text-white">
                <h5 class="modal-title" id="cronogramaModalLabel">Cronograma de Pagos</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body" id="cronogramaContent">
                <div class="text-center mb-4" id="cronogramaTitulo"></div>
                <div class="table-responsive">
                    <table class="table table-striped table-hover" id="tablaCronograma">
                        <thead>
                            <tr>
                                <th>Cuota</th>
                                <th>Mes</th>
                                <th>Fecha Vencimiento</th>
                                <th>Monto</th>
                                <th>Estado</th>
                            </tr>
                        </thead>
                        <tbody id="cronogramaCuerpo">
                            <!-- Aquí se cargará dinámicamente el cronograma -->
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-primary" onclick="imprimirCronograma()">
                    <i class="bi bi-printer"></i> Imprimir
                </button>
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
            </div>
        </div>
    </div>
</div>
            <!-- Pestaña de Resumen de Clientes -->
<!-- Pestaña de Resumen de Clientes -->
<!-- Optimización de la tabla de resumen de clientes -->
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
                                <th>Fecha de Pago</th>
                                <th>Estado</th>
                                <th>Total Pagado</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                       <!-- Reemplaza la parte del bucle que muestra la tabla de clientes en la pestaña de resumen por esto -->
<tbody>
    <?php 
    // Usamos un array auxiliar para verificar qué IDs ya hemos mostrado
    $clientesYaMostrados = [];
    
    foreach ($todosLosClientes as $cliente): 
        // Solo mostramos el cliente si no se mostró antes
        if (!in_array($cliente['id'], $clientesYaMostrados)):
            // Agregamos el ID a la lista de mostrados
            $clientesYaMostrados[] = $cliente['id'];
    ?>
        <tr>
            <td><?php echo $cliente['apellidos']; ?></td>
            <td><?php echo $cliente['nombres']; ?></td>
            <td><?php echo $cliente['dni']; ?></td>
            <td><?php echo $cliente['manzana']; ?></td>
            <td><?php echo $cliente['lote']; ?></td>
            <td>S/. <?php echo number_format($cliente['precio_lote'], 2); ?></td>
            <td>S/. <?php echo number_format($cliente['cuota_mensual'], 2); ?></td>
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
                <?php elseif ($cliente['ultimo_estado'] == 'financiado'): ?>
                    <span class="badge bg-info">Financiado</span>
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
                <?php else: ?>
                    <span class="badge bg-sin-pagos">Sin pagos</span>
                <?php endif; ?>
            </td>
            <td>S/. <?php echo number_format($cliente['total_pagado'], 2); ?></td>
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
                    <button type="button" class="btn btn-sm btn-info" onclick="verCronogramaCliente('<?php echo $cliente['dni']; ?>')">
                        <i class="bi bi-calendar"></i> Cronograma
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
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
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
    if (document.getElementById('tablaClientes')) {
        // Destruir tabla existente si ya fue inicializada
        if ($.fn.DataTable.isDataTable('#tablaClientes')) {
            $('#tablaClientes').DataTable().destroy();
        }
        
        // Inicializar solo una vez
        $('#tablaClientes').DataTable({
            "language": {
                "url": "//cdn.datatables.net/plug-ins/1.10.21/i18n/Spanish.json"
            },
            "responsive": true,
            "order": [[0, 'asc']],
            "paging": true,
            "searching": true,
            "retrieve": true
        });
    }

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
        estadoSelect.addEventListener('change', mostrarCamposAdicionales);
    }
});


    // Función corregida para mostrar/ocultar campos adicionales según el estado seleccionado
   function mostrarCamposAdicionales() {
    var estado = document.getElementById("estado").value;
    var campoInicial = document.getElementById("campo-inicial");
    var campoReserva = document.getElementById("campo-reserva");
    var campoCuotas = document.getElementById("campo-cuotas");
    var campoCronograma = document.getElementById("campo-cronograma");
    
    // Ocultar todos los campos adicionales
    const campoInteres = document.getElementById("campo-interes");
        if (campoInicial) campoInicial.style.display  = "none";
        if (campoInteres) campoInteres.style.display   = "none";
    if (campoReserva) campoReserva.style.display = "none";
    if (campoCuotas) campoCuotas.style.display = "none";
    if (campoCronograma) campoCronograma.style.display = "none";
    
    // Mostrar campos según estado seleccionado
    if (estado === "financiado") {
        if (campoInicial)  campoInicial.style.display  = "block";
            if (campoInteres)  campoInteres.style.display  = "block";
        if (campoCuotas) campoCuotas.style.display = "block";
        if (campoCronograma) campoCronograma.style.display = "block";
    } else if (estado === "reservado") {
        if (campoReserva) campoReserva.style.display = "block";
    }
}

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
function verCronograma() {
    // Obtener el selector de número de cuotas
    const numeroCuotasSelect = document.getElementById('numero_cuotas_financiamiento');
    
    // Verificar si el elemento existe y obtener su valor
    let numeroCuotas = 12; // Valor por defecto
    if (numeroCuotasSelect && numeroCuotasSelect.value) {
        numeroCuotas = parseInt(numeroCuotasSelect.value);
    }
    
    // Obtener el precio del terreno
    const montoInput = document.getElementById('monto');
    
    if (!montoInput || !montoInput.value || parseFloat(montoInput.value) <= 0) {
        alert('Por favor, ingresa un monto válido mayor a cero');
        return;
    }
    
    // Calcular monto por cuota (precio total / número de cuotas)
    const precioTotal = parseFloat(montoInput.value);
    
    // CORRECCIÓN: Asegurar precisión en cálculos monetarios con 2 decimales
    const montoPorCuota = Math.round((precioTotal / numeroCuotas) * 100) / 100;
    
    // CORRECCIÓN: Calcular el ajuste necesario para la última cuota
    let montoTotalCalculado = montoPorCuota * numeroCuotas;
    let ajusteUltimaCuota = Math.round((precioTotal - montoTotalCalculado) * 100) / 100;
    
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
    const nombreCompleto = `${nombreCliente} ${apellidoCliente}`;
    
    // Limpiar el cuerpo de la tabla
    document.getElementById('cronogramaCuerpo').innerHTML = '';
    document.getElementById('cronogramaTitulo').innerHTML = `
        <h4>Cliente: ${nombreCompleto}</h4>
        <p>Financiamiento a ${numeroCuotas} cuota(s)</p>
        <p>Precio total: S/. ${precioTotal.toFixed(2)}</p>
        <p>Monto por cuota: S/. ${montoPorCuota.toFixed(2)}</p>
    `;
    
    // Fecha de inicio (usar la fecha actual)
    const fechaInicio = document.getElementById('fecha_pago')?.value || new Date().toISOString().split('T')[0];
    let fecha = new Date(fechaInicio);
    
    // Nombres de los meses en español
    const meses = ['Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio', 'Julio', 'Agosto', 'Septiembre', 'Octubre', 'Noviembre', 'Diciembre'];
    
    // Generar filas para cada cuota
    for (let i = 1; i <= numeroCuotas; i++) {
        const mesNombre = meses[fecha.getMonth()];
        const anio = fecha.getFullYear();
        const dia = fecha.getDate();
        
        // Formatear fecha para mostrar (DD/MM/YYYY)
        const fechaFormateada = `${dia.toString().padStart(2, '0')}/${(fecha.getMonth() + 1).toString().padStart(2, '0')}/${anio}`;
        
        // CORRECCIÓN: Aplicar el ajuste a la última cuota
        const montoCuotaActual = i === numeroCuotas ? montoPorCuota + ajusteUltimaCuota : montoPorCuota;
        
        // Crear fila de la tabla
        const fila = document.createElement('tr');
        fila.innerHTML = `
            <td>${i}</td>
            <td>${mesNombre} ${anio}</td>
            <td>${fechaFormateada}</td>
            <td>S/. ${montoCuotaActual.toFixed(2)}</td>
            <td><span class="badge bg-warning">Pendiente</span></td>
        `;
        
        document.getElementById('cronogramaCuerpo').appendChild(fila);
        
        // Avanzar al siguiente mes para la próxima cuota
        fecha.setMonth(fecha.getMonth() + 1);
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
        fecha_inicio: fechaInicio
    });
} 
    // Función mejorada para ver el cronograma de un cliente desde el resumen
    function verCronogramaCliente(dni) {
    // Verificar que tenemos un DNI válido
    if (!dni) {
        alert('Error: No se proporcionó un DNI válido');
        return;
    }
    
    // Mostrar indicador de carga
    document.getElementById('cronogramaCuerpo').innerHTML = '<tr><td colspan="5" class="text-center"><div class="spinner-border text-primary" role="status"><span class="visually-hidden">Cargando...</span></div></td></tr>';
    document.getElementById('cronogramaTitulo').innerHTML = '<h4>Cargando datos...</h4>';
    
    // Mostrar el modal mientras carga
    const cronogramaModal = new bootstrap.Modal(document.getElementById('cronogramaModal'));
    cronogramaModal.show();
    
    // Hacer una petición al servidor para obtener los datos del cronograma
    fetch('cronogramaprueba.php?dni=' + dni)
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
            
            // Llenar el modal con los datos del cliente
            document.getElementById('cronogramaTitulo').innerHTML = `
                <h4>Cliente: ${data.cliente.nombres} ${data.cliente.apellidos}</h4>
                <p>Financiamiento a ${data.cuotas.length} cuota(s)</p>
                <p>Precio total: S/. ${parseFloat(data.cliente.precio_lote).toFixed(2)}</p>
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
                
                const fila = document.createElement('tr');
                fila.innerHTML = `
                    <td>${cuota.numero_cuota || index + 1}</td>
                    <td>${mesNombre} ${anio}</td>
                    <td>${fechaFormateada}</td>
                    <td>S/. ${parseFloat(cuota.monto).toFixed(2)}</td>
                    <td>
                        ${cuota.estado === 'pendiente' ? '<span class="badge bg-warning">Pendiente</span>' : 
                        cuota.estado === 'pagado' ? '<span class="badge bg-success">Pagado</span>' : 
                        '<span class="badge bg-danger">Atrasado</span>'}
                    </td>
                `;
                
                document.getElementById('cronogramaCuerpo').appendChild(fila);
            });
        })
        .catch(error => {
            console.error('Error:', error);
            document.getElementById('cronogramaTitulo').innerHTML = '<h4>Error</h4>';
            document.getElementById('cronogramaCuerpo').innerHTML = `
                <tr><td colspan="5" class="text-center text-danger">
                    No se pudo cargar el cronograma de pagos: ${error.message}
                </td></tr>
            `;
        });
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
function togglePagoInicialReserva() {
    const estado = document.getElementById('estado').value;
    const divPagoInicial = document.getElementById('div_pago_inicial');
    const divMontoReserva = document.getElementById('div_monto_reserva');
    const numeroCuotas = document.getElementById('numero_cuotas');
    
    // Ocultar todos primero
    divPagoInicial.style.display = 'none';
    divMontoReserva.style.display = 'none';
    
    // Mostrar según el estado seleccionado
    if (estado === 'financiado') {
        divPagoInicial.style.display = 'block';
        numeroCuotas.disabled = false;
    } else if (estado === 'reservado') {
        divMontoReserva.style.display = 'block';
        numeroCuotas.disabled = true;
    } else {
        numeroCuotas.disabled = (estado !== 'financiado');
    }
}

// Ejecutar al cargar la página
document.addEventListener('DOMContentLoaded', function() {
    togglePagoInicialReserva();
});
        </script>
    </body>
</html>