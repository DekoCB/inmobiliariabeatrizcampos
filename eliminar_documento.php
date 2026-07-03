<?php
// eliminar_documento.php
// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Log all incoming requests for debugging
file_put_contents('delete_debug.log', 
    date('Y-m-d H:i:s') . "\n" .
    "REQUEST_METHOD: " . $_SERVER['REQUEST_METHOD'] . "\n" . 
    "POST: " . print_r($_POST, true) . "\n" .
    "GET: " . print_r($_GET, true) . "\n" .
    "REQUEST: " . print_r($_REQUEST, true) . "\n" .
    "------------------------------------------------\n", 
    FILE_APPEND
);

// Set content type to JSON
header('Content-Type: application/json');

// Accept both GET and POST for compatibility
if (($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['id_documento'])) || 
    ($_SERVER["REQUEST_METHOD"] == "GET" && isset($_GET['id']))) {
    
    // Get document ID from either POST or GET
    $id_documento = isset($_POST['id_documento']) ? intval($_POST['id_documento']) : intval($_GET['id']);
    
    // Database connection
    $servername = "localhost";
    $username = "u188616411_pedregal_leon";  
    $password = "Pedr3gal";
    $dbname = "u188616411_pedregal";
    
    // Create connection
    $conn = new mysqli($servername, $username, $password, $dbname);
    
    // Check connection
    if ($conn->connect_error) {
        echo json_encode(['success' => false, 'message' => "Error de conexión: " . $conn->connect_error]);
        exit;
    }
    
    // Set charset
    $conn->set_charset("utf8");
    
    // Get file path before deleting the record
    $sql_get_path = "SELECT ruta_archivo FROM documentos WHERE id_documento = ?";
    $stmt_get_path = $conn->prepare($sql_get_path);
    
    if ($stmt_get_path) {
        $stmt_get_path->bind_param("i", $id_documento);
        $stmt_get_path->execute();
        $result = $stmt_get_path->get_result();
        
        if ($result->num_rows > 0) {
            $doc = $result->fetch_assoc();
            $file_path = $doc['ruta_archivo'];
            
            // Delete the database record
            $sql_delete = "DELETE FROM documentos WHERE id_documento = ?";
            $stmt_delete = $conn->prepare($sql_delete);
            
            if ($stmt_delete) {
                $stmt_delete->bind_param("i", $id_documento);
                
                if ($stmt_delete->execute()) {
                    // Try to delete the physical file
                    $file_deleted = false;
                    if (file_exists($file_path)) {
                        $file_deleted = unlink($file_path);
                    }
                    
                    echo json_encode([
                        'success' => true, 
                        'message' => 'Documento eliminado correctamente' . 
                                   ($file_deleted ? '' : ' (archivo físico no encontrado)')
                    ]);
                } else {
                    echo json_encode([
                        'success' => false, 
                        'message' => 'Error al eliminar el documento: ' . $stmt_delete->error
                    ]);
                }
                
                $stmt_delete->close();
            } else {
                echo json_encode([
                    'success' => false, 
                    'message' => 'Error en la consulta: ' . $conn->error
                ]);
            }
        } else {
            echo json_encode([
                'success' => false, 
                'message' => 'No se encontró el documento con ID: ' . $id_documento
            ]);
        }
        
        $stmt_get_path->close();
    } else {
        echo json_encode([
            'success' => false, 
            'message' => 'Error en la consulta: ' . $conn->error
        ]);
    }
    
    $conn->close();
} else {
    echo json_encode([
        'success' => false, 
        'message' => 'Método de solicitud incorrecto o falta el ID del documento.'
    ]);
}
?>