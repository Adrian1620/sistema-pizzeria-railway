<?php
/**
 * Clase de Conexión a Base de Datos Mejorada
 * Cumple con ISO/IEC 25010 - Confiabilidad y Seguridad
 */
class Database {
    private $host;
    private $db_name;
    private $username;
    private $password;
    private $charset = 'utf8mb4';
    private $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
        PDO::ATTR_PERSISTENT => false, // Cambiar a true para conexiones persistentes si es necesario
        PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci"
    ];
    public $conn;

    public function __construct() {
        // Cargar variables de entorno si están disponibles
        $this->host = $_ENV['DB_HOST'] ?? 'localhost';
        $this->db_name = $_ENV['DB_NAME'] ?? 'pizzeria';
        $this->username = $_ENV['DB_USER'] ?? 'root';
        $this->password = $_ENV['DB_PASS'] ?? '';
    }

    public function getConnection() {
        $this->conn = null;

        try {
            $dsn = "mysql:host=" . $this->host . ";dbname=" . $this->db_name . ";charset=" . $this->charset;
            $this->conn = new PDO($dsn, $this->username, $this->password, $this->options);
            
            // Log de conexión exitosa
            if (class_exists('Logger')) {
                Logger::info("Database connection established");
            }
            
        } catch (PDOException $exception) {
            // Log de error de conexión
            if (class_exists('Logger')) {
                Logger::critical("Database connection failed", [
                    'error' => $exception->getMessage(),
                    'host' => $this->host,
                    'database' => $this->db_name
                ]);
            }
            
            // En producción, no mostrar detalles del error
            if (defined('DEBUG') && DEBUG) {
                echo "Connection error: " . $exception->getMessage();
            } else {
                echo "Error de conexión a la base de datos. Contacte al administrador.";
            }
        }

        return $this->conn;
    }
    
    /**
     * Verificar conexión
     */
    public function testConnection() {
        try {
            $conn = $this->getConnection();
            if ($conn) {
                $stmt = $conn->prepare("SELECT 1");
                $stmt->execute();
                return true;
            }
            return false;
        } catch (Exception $e) {
            return false;
        }
    }
    
    /**
     * Obtener información de la conexión
     */
    public function getConnectionInfo() {
        if ($this->conn) {
            return [
                'server_version' => $this->conn->getAttribute(PDO::ATTR_SERVER_VERSION),
                'client_version' => $this->conn->getAttribute(PDO::ATTR_CLIENT_VERSION),
                'connection_status' => $this->conn->getAttribute(PDO::ATTR_CONNECTION_STATUS)
            ];
        }
        return null;
    }
    
    /**
     * Ejecutar transacción
     */
    public function transaction($callback) {
        $conn = $this->getConnection();
        if (!$conn) {
            return false;
        }
        
        try {
            $conn->beginTransaction();
            $result = call_user_func($callback, $conn);
            
            if ($result === false) {
                $conn->rollBack();
                return false;
            }
            
            $conn->commit();
            return $result;
            
        } catch (Exception $e) {
            $conn->rollBack();
            
            if (class_exists('Logger')) {
                Logger::error("Database transaction failed", [
                    'error' => $e->getMessage()
                ]);
            }
            
            return false;
        }
    }
}
