<?php
// diagnostic.php - Script independiente para diagnosticar el sistema

session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Configuración de proyectos (copiar del archivo principal)
$proyectos = [
    'pedregal' => [
        'nombre' => 'Proyecto Pedregal',
        'servidor' => 'localhost',
        'usuario' => 'u188616411_pedregal_leon',
        'password' => 'Pedr3gal',
        'bd' => 'u188616411_pedregal'
    ],
        'Apata 1' => [
        'nombre' => 'Proyecto Apata 1',
        'servidor' => 'localhost',
        'usuario' => 'u188616411_apata1',
        'password' => 'Apata1_Leon',
        'bd' => 'u188616411_apata1'
    ],
        'Apata 2' => [
        'nombre' => 'Proyecto Apata 2',
        'servidor' => 'localhost',
        'usuario' => 'u188616411_apata2',
        'password' => 'Apata2_Leon',
        'bd' => 'u188616411_apata2'
    ],
        'Guindales' => [
        'nombre' => 'Proyecto Guindales',
        'servidor' => 'localhost',
        'usuario' => 'u188616411_leon',
        'password' => 'Le0n2025',
        'bd' => 'u188616411_leon_sistema'
    ],
        'Orcotuna' => [
        'nombre' => 'Proyecto Orcotuna',
        'servidor' => 'localhost',
        'usuario' => 'u188616411_encan_orcotuna',
        'password' => 'encanto#1412Orco',
        'bd' => 'u188616411_encan_orcotuna'
    ],
        'Pilcomayo' => [
        'nombre' => 'Proyecto Pilcomayo',
        'servidor' => 'localhost',
        'usuario' => 'u188616411_pilcomayo',
        'password' => 'P1lC0m4yo_L30n',
        'bd' => 'u188616411_pilcomayo'
    ],
            'Sicaya' => [
        'nombre' => 'Proyecto Sicaya',
        'servidor' => 'localhost',
        'usuario' => 'u188616411_sicaya',
        'password' => 'Sicaya_Leon29',
        'bd' => 'u188616411_sicaya'
    ],
    // Agregar el resto de proyectos...
];

function test_db_connection($config) {
    echo "<h3>Probando conexión: {$config['nombre']}</h3>";
    
    try {
        $conn = new mysqli($config['servidor'], $config['usuario'], $config['password'], $config['bd']);
        
        if ($conn->connect_error) {
            echo "<p style='color:red'>❌ Error de conexión: " . $conn->connect_error . "</p>";
            return false;
        }
        
        echo "<p style='color:green'>✅ Conexión exitosa</p>";
        
        // Verificar tablas principales
        $tablas = ['clientes', 'cronograma_pagos', 'pagos'];
        foreach ($tablas as $tabla) {
            $result = $conn->query("SHOW TABLES LIKE '$tabla'");
            if ($result && $result->num_rows > 0) {
                echo "<p style='color:green'>✅ Tabla '$tabla' existe</p>";
                
                // Contar registros
                $count_result = $conn->query("SELECT COUNT(*) as total FROM $tabla");
                if ($count_result) {
                    $count = $count_result->fetch_assoc();
                    echo "<p>📊 Registros en '$tabla': {$count['total']}</p>";
                }
            } else {
                echo "<p style='color:red'>❌ Tabla '$tabla' NO existe</p>";
            }
        }
        
        $conn->close();
        return true;
    } catch (Exception $e) {
        echo "<p style='color:red'>❌ Excepción: " . $e->getMessage() . "</p>";
        return false;
    }
}

function test_session() {
    echo "<h3>Estado de la Sesión</h3>";
    echo "<p>Session ID: " . session_id() . "</p>";
    echo "<p>Session Status: " . session_status() . "</p>";
    
    if (isset($_SESSION['cliente_logueado'])) {
        echo "<p style='color:green'>✅ Cliente logueado</p>";
        echo "<pre>" . print_r($_SESSION['cliente_logueado'], true) . "</pre>";
    } else {
        echo "<p style='color:orange'>⚠️ No hay cliente logueado</p>";
    }
    
    if (isset($_SESSION['proyecto_actual'])) {
        echo "<p style='color:green'>✅ Proyecto actual: " . $_SESSION['proyecto_actual'] . "</p>";
    } else {
        echo "<p style='color:orange'>⚠️ No hay proyecto actual</p>";
    }
}

function test_permissions() {
    echo "<h3>Permisos del Sistema</h3>";
    
    $paths = [
        '.' => 'Directorio actual',
        'uploads' => 'Directorio uploads',
        'uploads/comprobantes' => 'Directorio comprobantes'
    ];
    
    foreach ($paths as $path => $desc) {
        if (is_dir($path)) {
            $perms = substr(sprintf('%o', fileperms($path)), -4);
            $writable = is_writable($path) ? '✅' : '❌';
            echo "<p>$writable $desc ($path) - Permisos: $perms</p>";
        } else {
            echo "<p>❌ $desc ($path) - NO EXISTE</p>";
            // Intentar crear directorio
            if (mkdir($path, 0755, true)) {
                echo "<p>✅ Directorio creado: $path</p>";
            } else {
                echo "<p>❌ No se pudo crear: $path</p>";
            }
        }
    }
}

function test_php_config() {
    echo "<h3>Configuración PHP</h3>";
    
    $configs = [
        'PHP Version' => PHP_VERSION,
        'Upload Max Filesize' => ini_get('upload_max_filesize'),
        'Post Max Size' => ini_get('post_max_size'),
        'Max Execution Time' => ini_get('max_execution_time'),
        'Memory Limit' => ini_get('memory_limit'),
        'Display Errors' => ini_get('display_errors') ? 'On' : 'Off',
        'Log Errors' => ini_get('log_errors') ? 'On' : 'Off',
        'Error Log' => ini_get('error_log') ?: 'Not set'
    ];
    
    foreach ($configs as $key => $value) {
        echo "<p><strong>$key:</strong> $value</p>";
    }
}

function simulate_ajax_request() {
    echo "<h3>Simulando Solicitud AJAX</h3>";
    
    if (isset($_SESSION['cliente_logueado'])) {
        $cliente_id = $_SESSION['cliente_logueado']['id'] ?? null;
        $proyecto_key = $_SESSION['proyecto_actual'] ?? null;
        
        if ($cliente_id && $proyecto_key) {
            echo "<p>✅ Datos disponibles para AJAX:</p>";
            echo "<p>- Cliente ID: $cliente_id</p>";
            echo "<p>- Proyecto: $proyecto_key</p>";
            
            // Simular obtención de resumen financiero
            try {
                $config = $GLOBALS['proyectos'][$proyecto_key];
                $conn = new mysqli($config['servidor'], $config['usuario'], $config['password'], $config['bd']);
                
                if (!$conn->connect_error) {
                    $stmt = $conn->prepare("SELECT precio_lote, total_pagado, precio_restante FROM clientes WHERE id = ?");
                    $stmt->bind_param("i", $cliente_id);
                    $stmt->execute();
                    $result = $stmt->get_result();
                    
                    if ($cliente = $result->fetch_assoc()) {
                        echo "<p style='color:green'>✅ Datos del cliente obtenidos:</p>";
                        echo "<pre>" . print_r($cliente, true) . "</pre>";
                    } else {
                        echo "<p style='color:red'>❌ No se encontraron datos del cliente</p>";
                    }
                    
                    $stmt->close();
                    $conn->close();
                } else {
                    echo "<p style='color:red'>❌ Error de conexión: " . $conn->connect_error . "</p>";
                }
            } catch (Exception $e) {
                echo "<p style='color:red'>❌ Error en simulación: " . $e->getMessage() . "</p>";
            }
        } else {
            echo "<p style='color:red'>❌ Faltan datos: Cliente ID o Proyecto</p>";
        }
    } else {
        echo "<p style='color:orange'>⚠️ No se puede simular - no hay cliente logueado</p>";
    }
}

// Ejecutar diagnósticos
?>
<!DOCTYPE html>
<html>
<head>
    <title>Diagnóstico del Sistema de Pagos</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        .container { max-width: 800px; margin: 0 auto; }
        h1 { color: #333; }
        h3 { color: #666; border-bottom: 2px solid #eee; padding-bottom: 5px; }
        pre { background: #f5f5f5; padding: 10px; border-radius: 5px; }
        .section { margin: 20px 0; padding: 15px; border: 1px solid #ddd; border-radius: 5px; }
    </style>
</head>
<body>
    <div class="container">
        <h1>🔍 Diagnóstico del Sistema de Pagos</h1>
        
        <div class="section">
            <?php test_php_config(); ?>
        </div>
        
        <div class="section">
            <?php test_permissions(); ?>
        </div>
        
        <div class="section">
            <?php test_session(); ?>
        </div>
        
        <div class="section">
            <?php
            foreach ($proyectos as $key => $config) {
                echo "<div style='margin-bottom: 20px;'>";
                test_db_connection($config);
                echo "</div>";
            }
            ?>
        </div>
        
        <div class="section">
            <?php simulate_ajax_request(); ?>
        </div>
        
        <div class="section">
            <h3>Acciones de Prueba</h3>
            <p><a href="?test_session=1" style="color: blue;">🔄 Recargar diagnóstico</a></p>
            <p><a href="?clear_session=1" style="color: red;">🗑️ Limpiar sesión</a></p>
            <?php
            if (isset($_GET['clear_session'])) {
                session_destroy();
                echo "<p style='color: green'>✅ Sesión limpiada</p>";
            }
            ?>
        </div>
    </div>
</body>
</html>