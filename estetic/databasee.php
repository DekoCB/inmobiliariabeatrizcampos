<?php
// database.php - Configuración y creación de base de datos

class Database {
    private $host = "localhost";
    private $db_name = "u188616411_estetic";
    private $username = "u188616411_estetic";
    private $password = "Estetic_2025";
    public $conn;

    public function getConnection() {
        $this->conn = null;
        try {
            $this->conn = new PDO("mysql:host=" . $this->host . ";dbname=" . $this->db_name, 
                                  $this->username, $this->password);
            $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $this->conn->exec("set names utf8mb4");
        } catch(PDOException $exception) {
            echo "Error de conexión: " . $exception->getMessage();
        }
        return $this->conn;
    }

    public function createTables() {
        try {
            $conn = $this->getConnection();

            // Tabla de productos (almacén)
            $query = "CREATE TABLE IF NOT EXISTS productos (
                id INT AUTO_INCREMENT PRIMARY KEY,
                nombre VARCHAR(255) NOT NULL,
                descripcion TEXT,
                precio DECIMAL(10,2) NOT NULL,
                stock INT DEFAULT 0,
                imagen VARCHAR(255),
                tienda VARCHAR(50),
                fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                fecha_actualizacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
            $conn->exec($query);

            // Tabla de servicios
            $query = "CREATE TABLE IF NOT EXISTS servicios (
                id INT AUTO_INCREMENT PRIMARY KEY,
                nombre VARCHAR(255) NOT NULL,
                descripcion TEXT,
                precio DECIMAL(10,2) NOT NULL,
                tienda VARCHAR(50),
                fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
            $conn->exec($query);

            // Tabla de clientes
            $query = "CREATE TABLE IF NOT EXISTS clientes (
                id INT AUTO_INCREMENT PRIMARY KEY,
                nombre VARCHAR(255) NOT NULL,
                email VARCHAR(255),
                telefono VARCHAR(50),
                direccion TEXT,
                google_calendar_id VARCHAR(255),
                fecha_registro TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
            $conn->exec($query);

            // Tabla de ventas (ingresos)
            $query = "CREATE TABLE IF NOT EXISTS ventas (
                id INT AUTO_INCREMENT PRIMARY KEY,
                cliente_id INT,
                tipo VARCHAR(20) NOT NULL,
                producto_id INT,
                servicio_id INT,
                cantidad INT DEFAULT 1,
                precio_unitario DECIMAL(10,2) NOT NULL,
                precio_total DECIMAL(10,2) NOT NULL,
                tienda VARCHAR(50),
                descripcion TEXT,
                fecha_venta TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (cliente_id) REFERENCES clientes(id) ON DELETE SET NULL,
                FOREIGN KEY (producto_id) REFERENCES productos(id) ON DELETE SET NULL,
                FOREIGN KEY (servicio_id) REFERENCES servicios(id) ON DELETE SET NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
            $conn->exec($query);

            // Tabla de egresos
            $query = "CREATE TABLE IF NOT EXISTS egresos (
                id INT AUTO_INCREMENT PRIMARY KEY,
                tipo VARCHAR(50) NOT NULL,
                categoria VARCHAR(100) NOT NULL,
                monto DECIMAL(10,2) NOT NULL,
                descripcion TEXT,
                es_fijo BOOLEAN DEFAULT FALSE,
                tienda VARCHAR(50),
                fecha_egreso DATE NOT NULL,
                fecha_registro TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
            $conn->exec($query);

            // Tabla de recordatorios
            $query = "CREATE TABLE IF NOT EXISTS recordatorios (
                id INT AUTO_INCREMENT PRIMARY KEY,
                titulo VARCHAR(255) NOT NULL,
                descripcion TEXT,
                fecha_recordatorio DATETIME NOT NULL,
                tipo VARCHAR(50),
                cliente_id INT,
                google_event_id VARCHAR(255),
                completado BOOLEAN DEFAULT FALSE,
                fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (cliente_id) REFERENCES clientes(id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
            $conn->exec($query);

            // Tabla de configuración
            $query = "CREATE TABLE IF NOT EXISTS configuracion (
                id INT AUTO_INCREMENT PRIMARY KEY,
                clave VARCHAR(100) UNIQUE NOT NULL,
                valor TEXT,
                fecha_actualizacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
            $conn->exec($query);

            return true;
            
        } catch(PDOException $exception) {
            error_log("Error al crear tablas: " . $exception->getMessage());
            return false;
        }
    }
}

// NO ejecutar automáticamente - solo cuando se necesite
// Si necesitas crear las tablas, descomenta estas líneas una sola vez:
// $database = new Database();
// $database->createTables();
// echo "Tablas creadas exitosamente";
?>