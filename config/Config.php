<?php
/**
 * Configuración Global del Sistema
 * Cumple con ISO/IEC 25010 - Mantenibilidad y Portabilidad
 */

// Cargar variables de entorno desde archivo .env si existe
if (file_exists(__DIR__ . '/../.env')) {
    $lines = file(__DIR__ . '/../.env', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        if (strpos($line, '=') !== false && strpos($line, '#') !== 0) {
            list($key, $value) = explode('=', $line, 2);
            $_ENV[trim($key)] = trim($value);
        }
    }
}

// Definir constantes de entorno
define('DEBUG', ($_ENV['DEBUG'] ?? 'false') === 'true');
define('APP_NAME', $_ENV['APP_NAME'] ?? 'Pizza4elements');
define('APP_VERSION', '1.0.0');
define('APP_ENV', $_ENV['APP_ENV'] ?? (DEBUG ? 'development' : 'production'));

// Configuración de base de datos desde variables de entorno
define('DB_HOST', $_ENV['DB_HOST'] ?? 'localhost');
define('DB_NAME', $_ENV['DB_NAME'] ?? 'pizzeria');
define('DB_USER', $_ENV['DB_USER'] ?? 'root');
define('DB_PASS', $_ENV['DB_PASS'] ?? '');
define('DB_CHARSET', 'utf8mb4');

// Configuración de seguridad
define('SESSION_TIMEOUT', 3600); // 1 hora
define('MAX_LOGIN_ATTEMPTS', 5);
define('LOGIN_LOCKOUT_TIME', 900); // 15 minutos
define('CSRF_TOKEN_LENGTH', 32);

// Configuración de archivos
define('UPLOAD_MAX_SIZE', 5 * 1024 * 1024); // 5MB
define('ALLOWED_FILE_TYPES', ['jpg', 'jpeg', 'png', 'gif', 'pdf']);
define('UPLOAD_PATH', __DIR__ . '/../uploads/');

// Configuración de logs
define('LOG_LEVEL', DEBUG ? 'DEBUG' : 'INFO');
define('LOG_DIR', __DIR__ . '/../logs/');
define('LOG_MAX_SIZE', 10 * 1024 * 1024); // 10MB
define('LOG_RETENTION_DAYS', 30);

// Configuración de caché
define('CACHE_DIR', __DIR__ . '/../cache/');
define('CACHE_DEFAULT_TTL', 3600); // 1 hora
define('CACHE_MAX_SIZE', 100 * 1024 * 1024); // 100MB

// Configuración de backups
define('BACKUP_DIR', __DIR__ . '/../backups/');
define('BACKUP_MAX_FILES', 10);
define('BACKUP_SCHEDULE', 'daily'); // daily, weekly, monthly

// Configuración de paginación
define('DEFAULT_ITEMS_PER_PAGE', 10);
define('PAGINATION_MAX_ITEMS', 100);

// Configuración de email
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_USERNAME', '');
define('SMTP_PASSWORD', '');
define('SMTP_ENCRYPTION', 'tls');
define('ADMIN_EMAIL', 'admin@pizza4elements.com');

// Configuración de monitoreo
define('HEALTH_CHECK_INTERVAL', 300); // 5 minutos
define('ALERT_EMAIL', 'alerts@pizza4elements.com');

// Configuración de la aplicación
define('TIMEZONE', 'America/Guatemala');
define('CURRENCY', 'Q');
define('CURRENCY_SYMBOL', 'Q');
define('DATE_FORMAT', 'd/m/Y');
define('DATETIME_FORMAT', 'd/m/Y H:i:s');

// Configuración de URLs dinámicas para Railway
define('BASE_URL', $_ENV['BASE_URL'] ?? 'http://localhost/');
define('ASSETS_URL', BASE_URL . 'public/');
define('IMAGES_URL', ASSETS_URL . 'images/');

// Configuración de roles
define('ROLES', [
    'admin' => 'Administrador',
    'gerente' => 'Gerente',
    'empleado' => 'Empleado'
]);

// Configuración de permisos
define('PERMISSIONS', [
    'admin' => [
        'usuarios', 'empleados', 'sucursales', 'menus', 'pedidos',
        'facturas', 'inventario', 'movimientoinventario'
    ],
    'gerente' => [
        'pedidos', 'facturas', 'inventario', 'movimientoinventario'
    ],
    'empleado' => [
        'pedidos', 'facturas'
    ]
]);

// Configuración de validación
define('VALIDATION_RULES', [
    'username' => [
        'min_length' => 3,
        'max_length' => 50,
        'pattern' => '/^[a-zA-Z0-9_-]+$/'
    ],
    'password' => [
        'min_length' => 8,
        'max_length' => 128,
        'require_uppercase' => true,
        'require_lowercase' => true,
        'require_numbers' => true
    ],
    'email' => [
        'max_length' => 255,
        'validate_format' => true
    ],
    'phone' => [
        'min_length' => 8,
        'max_length' => 15,
        'pattern' => '/^[0-9+\-\s()]+$/'
    ]
]);

/**
 * Inicializar configuración
 */
class Config {
    
    /**
     * Obtener valor de configuración
     */
    public static function get($key, $default = null) {
        return defined($key) ? constant($key) : $default;
    }
    
    /**
     * Verificar si estamos en modo debug
     */
    public static function isDebug() {
        return defined('DEBUG') && DEBUG === true;
    }
    
    /**
     * Verificar si estamos en producción
     */
    public static function isProduction() {
        return defined('APP_ENV') && APP_ENV === 'production';
    }
    
    /**
     * Obtener URL completa
     */
    public static function url($path = '') {
        $baseUrl = self::get('BASE_URL', '/');
        return rtrim($baseUrl, '/') . '/' . ltrim($path, '/');
    }
    
    /**
     * Obtener URL de assets
     */
    public static function asset($path) {
        return self::get('ASSETS_URL', '/') . ltrim($path, '/');
    }
    
    /**
     * Obtener URL de imágenes
     */
    public static function image($path) {
        return self::get('IMAGES_URL', '/') . ltrim($path, '/');
    }
    
    /**
     * Configurar zona horaria
     */
    public static function setTimezone() {
        $timezone = self::get('TIMEZONE', 'UTC');
        date_default_timezone_set($timezone);
    }
    
    /**
     * Configurar manejo de errores
     */
    public static function setErrorHandling() {
        if (self::isProduction()) {
            error_reporting(0);
            ini_set('display_errors', 0);
            ini_set('log_errors', 1);
        } else {
            error_reporting(E_ALL);
            ini_set('display_errors', 1);
            ini_set('log_errors', 1);
        }
    }
    
    /**
     * Obtener configuración de base de datos
     */
    public static function getDatabaseConfig() {
        return [
            'host' => self::get('DB_HOST', 'localhost'),
            'dbname' => self::get('DB_NAME', 'pizzeria'),
            'username' => self::get('DB_USER', 'root'),
            'password' => self::get('DB_PASS', ''),
            'charset' => self::get('DB_CHARSET', 'utf8mb4')
        ];
    }
    
    /**
     * Obtener configuración de email
     */
    public static function getEmailConfig() {
        return [
            'host' => self::get('SMTP_HOST', ''),
            'port' => self::get('SMTP_PORT', 587),
            'username' => self::get('SMTP_USERNAME', ''),
            'password' => self::get('SMTP_PASSWORD', ''),
            'encryption' => self::get('SMTP_ENCRYPTION', 'tls')
        ];
    }
    
    /**
     * Validar configuración
     */
    public static function validate() {
        $errors = [];
        
        // Verificar directorios críticos
        $directories = [
            'LOG_DIR' => LOG_DIR,
            'CACHE_DIR' => CACHE_DIR,
            'BACKUP_DIR' => BACKUP_DIR,
            'UPLOAD_PATH' => UPLOAD_PATH
        ];
        
        foreach ($directories as $name => $path) {
            if (!is_dir($path)) {
                if (!mkdir($path, 0755, true)) {
                    $errors[] = "No se puede crear el directorio {$name}: {$path}";
                }
            }
            
            if (!is_writable($path)) {
                $errors[] = "El directorio {$name} no es escribible: {$path}";
            }
        }
        
        // Verificar conexión a base de datos
        try {
            // Incluir la clase Database si no está disponible
            if (!class_exists('Database')) {
                require_once __DIR__ . '/Database.php';
            }
            
            $database = new Database();
            if (!$database->testConnection()) {
                $errors[] = "No se puede conectar a la base de datos";
            }
        } catch (Exception $e) {
            $errors[] = "Error de base de datos: " . $e->getMessage();
        }
        
        return $errors;
    }
}

// Inicializar configuración
Config::setTimezone();
Config::setErrorHandling();

// Validar configuración en modo debug (solo si no estamos en un contexto de autoloader)
if (Config::isDebug() && !defined('SKIP_CONFIG_VALIDATION')) {
    try {
        $configErrors = Config::validate();
        if (!empty($configErrors)) {
            if (class_exists('Logger')) {
                foreach ($configErrors as $error) {
                    Logger::error("Configuration error", ['error' => $error]);
                }
            }
        }
    } catch (Exception $e) {
        // Ignorar errores de validación durante la carga inicial
        error_log("Config validation error: " . $e->getMessage());
    }
}
