<?php
// eliminar_documento.php
// Manejo de errores para depuración
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Verificar si la solicitud es por POST y si se recibió el ID del documento
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['id_documento'])) {
    // Conexión a la base de datos
$servername = "localhost";
$username = "u188616411_leon";
$password = "Le0n2025";
$dbname = "u188616411_leon_sistema";
    // Crear conexión
    $conn = new mysqli($servername, $username, $password, $dbname);

    // Verificar conexión
    if ($conn->connect_error) {
        die(json_encode(['success' => false, 'message' => "Error de conexión: " . $conn->connect_error]));
    }

    // Establecer charset
    $conn->set_charset("utf8");

    // Obtener el ID del documento a eliminar
    $id_documento = $_POST['id_documento'];
    
    // Primero, obtener la información del documento para borrar el archivo físico
    $sql_obtener = "SELECT ruta_archivo FROM documentos WHERE id_documento = ?";
    $stmt_obtener = $conn->prepare($sql_obtener);
    
    if ($stmt_obtener) {
        $stmt_obtener->bind_param("i", $id_documento);
        $stmt_obtener->execute();
        $result = $stmt_obtener->get_result();
        
        if ($result->num_rows > 0) {
            $documento = $result->fetch_assoc();
            $ruta_archivo = $documento['ruta_archivo'];
            
            // Eliminar el registro de la base de datos
            $sql_eliminar = "DELETE FROM documentos WHERE id_documento = ?";
            $stmt_eliminar = $conn->prepare($sql_eliminar);
            
            if ($stmt_eliminar) {
                $stmt_eliminar->bind_param("i", $id_documento);
                
                if ($stmt_eliminar->execute()) {
                    // Intentar eliminar el archivo físico
                    if (file_exists($ruta_archivo)) {
                        if (unlink($ruta_archivo)) {
                            echo json_encode(['success' => true, 'message' => 'Documento eliminado correctamente.']);
                        } else {
                            echo json_encode(['success' => true, 'message' => 'Documento eliminado de la base de datos, pero no se pudo eliminar el archivo físico.']);
                        }
                    } else {
                        echo json_encode(['success' => true, 'message' => 'Documento eliminado de la base de datos. El archivo físico no existía.']);
                    }
                } else {
                    echo json_encode(['success' => false, 'message' => 'Error al eliminar el documento: ' . $stmt_eliminar->error]);
                }
                
                $stmt_eliminar->close();
            } else {
                echo json_encode(['success' => false, 'message' => 'Error al preparar la consulta: ' . $conn->error]);
            }
        } else {
            echo json_encode(['success' => false, 'message' => 'No se encontró el documento con el ID proporcionado.']);
        }
        
        $stmt_obtener->close();
    } else {
        echo json_encode(['success' => false, 'message' => 'Error al preparar la consulta: ' . $conn->error]);
    }
    
    $conn->close();
} else {
    echo json_encode(['success' => false, 'message' => 'Método de solicitud incorrecto o falta el ID del documento.']);
}
?>