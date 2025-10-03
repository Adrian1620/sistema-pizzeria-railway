<?php
/**
 * Autoloader para el sistema Pizza4elements
 * Maneja la carga automática de clases
 */
class Autoloader {
    private static $loaded = [];
    
    /**
     * Registrar el autoloader
     */
    public static function register() {
        spl_autoload_register([self::class, 'load']);
    }
    
    /**
     * Cargar una clase
     */
    public static function load($className) {
        // Evitar cargar la misma clase múltiples veces
        if (isset(self::$loaded[$className])) {
            return;
        }
        
        // Definir rutas de clases en orden de prioridad
        $paths = [
            // Configuración (más alta prioridad)
            __DIR__ . '/../config/' . $className . '.php',
            
            // Utilidades (se cargan antes que otras clases que las necesiten)
            __DIR__ . '/Utils/' . $className . '.php',
            
            // Seguridad
            __DIR__ . '/Security/' . $className . '.php',
            
            // Monitoreo
            __DIR__ . '/Monitoring/' . $className . '.php',
            
            // Middleware
            __DIR__ . '/Middleware/' . $className . '.php',
            
            // Modelos
            __DIR__ . '/Model/' . $className . '.php',
            
            // Servicios
            __DIR__ . '/Service/' . $className . '.php',
            
            // Controladores
            __DIR__ . '/Controller/' . $className . '.php'
        ];
        
        // Buscar y cargar la clase
        foreach ($paths as $path) {
            if (file_exists($path)) {
                require_once $path;
                self::$loaded[$className] = $path;
                return;
            }
        }
    }
    
    /**
     * Cargar clases críticas del sistema
     */
    public static function loadCritical() {
        // Cargar Database primero, ya que Config lo necesita
        $databasePath = __DIR__ . '/../config/Database.php';
        if (file_exists($databasePath)) {
            require_once $databasePath;
            self::$loaded['Database'] = $databasePath;
        }
        
        // Luego cargar Config
        self::load('Config');
        
        // Finalmente Logger
        self::load('Logger');
    }
    
    /**
     * Obtener lista de clases cargadas
     */
    public static function getLoaded() {
        return self::$loaded;
    }
}

// Registrar el autoloader
Autoloader::register();

// Cargar clases críticas
Autoloader::loadCritical();
