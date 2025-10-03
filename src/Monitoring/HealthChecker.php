<?php
/**
 * Sistema de Monitoreo y Health Checks
 * Cumple con ISO/IEC 25010 - Confiabilidad
 */
class HealthChecker {
    private static $checks = [];
    private static $alerts = [];
    
    /**
     * Registrar un health check
     */
    public static function registerCheck($name, $callback, $critical = false) {
        self::$checks[$name] = [
            'callback' => $callback,
            'critical' => $critical,
            'last_check' => null,
            'status' => 'unknown'
        ];
    }
    
    /**
     * Ejecutar todos los health checks
     */
    public static function runAllChecks() {
        $results = [];
        $overallStatus = 'healthy';
        
        foreach (self::$checks as $name => $check) {
            try {
                $startTime = microtime(true);
                $result = call_user_func($check['callback']);
                $executionTime = microtime(true) - $startTime;
                
                $status = $result ? 'healthy' : 'unhealthy';
                
                if (!$result && $check['critical']) {
                    $overallStatus = 'critical';
                } elseif (!$result && $overallStatus === 'healthy') {
                    $overallStatus = 'degraded';
                }
                
                self::$checks[$name]['last_check'] = time();
                self::$checks[$name]['status'] = $status;
                
                $results[$name] = [
                    'status' => $status,
                    'execution_time' => round($executionTime * 1000, 2), // ms
                    'critical' => $check['critical']
                ];
                
                if (!$result) {
                    Logger::warning("Health check failed", [
                        'check' => $name,
                        'critical' => $check['critical']
                    ]);
                }
                
            } catch (Exception $e) {
                self::$checks[$name]['last_check'] = time();
                self::$checks[$name]['status'] = 'error';
                
                $results[$name] = [
                    'status' => 'error',
                    'error' => $e->getMessage(),
                    'critical' => $check['critical']
                ];
                
                if ($check['critical']) {
                    $overallStatus = 'critical';
                }
                
                Logger::error("Health check error", [
                    'check' => $name,
                    'error' => $e->getMessage()
                ]);
            }
        }
        
        return [
            'overall_status' => $overallStatus,
            'timestamp' => date('Y-m-d H:i:s'),
            'checks' => $results
        ];
    }
    
    /**
     * Obtener estado de un check específico
     */
    public static function getCheckStatus($name) {
        return self::$checks[$name] ?? null;
    }
    
    /**
     * Obtener métricas del sistema
     */
    public static function getSystemMetrics() {
        $metrics = [];
        
        // Uso de memoria
        $metrics['memory'] = [
            'current' => memory_get_usage(true),
            'peak' => memory_get_peak_usage(true),
            'limit' => ini_get('memory_limit')
        ];
        
        // Uso de CPU (aproximado)
        $metrics['cpu'] = [
            'load_average' => function_exists('sys_getloadavg') ? sys_getloadavg() : null
        ];
        
        // Espacio en disco
        $metrics['disk'] = [
            'free_space' => disk_free_space(__DIR__ . '/../../'),
            'total_space' => disk_total_space(__DIR__ . '/../../')
        ];
        
        // Conexiones de base de datos activas
        $metrics['database'] = [
            'active_connections' => self::getDatabaseConnections()
        ];
        
        return $metrics;
    }
    
    /**
     * Obtener estadísticas de la aplicación
     */
    public static function getApplicationStats() {
        $stats = [];
        
        // Usuarios activos (sesiones)
        $stats['active_users'] = count($_SESSION ?? []);
        
        // Archivos de log
        $logDir = __DIR__ . '/../../logs/';
        if (is_dir($logDir)) {
            $logFiles = glob($logDir . '*.log');
            $stats['log_files'] = count($logFiles);
            
            $totalLogSize = 0;
            foreach ($logFiles as $file) {
                $totalLogSize += filesize($file);
            }
            $stats['total_log_size'] = $totalLogSize;
        }
        
        // Backups
        $backupDir = __DIR__ . '/../../backups/';
        if (is_dir($backupDir)) {
            $backupFiles = glob($backupDir . '*.sql*');
            $stats['backup_files'] = count($backupFiles);
        }
        
        return $stats;
    }
    
    /**
     * Health check: Conexión a base de datos
     */
    public static function checkDatabase() {
        try {
            // Incluir la clase Database si no está disponible
            if (!class_exists('Database')) {
                require_once __DIR__ . '/../../config/Database.php';
            }
            
            $database = new Database();
            $db = $database->getConnection();
            
            if (!$db) {
                return false;
            }
            
            // Probar consulta simple
            $stmt = $db->prepare("SELECT 1");
            $result = $stmt->execute();
            
            return $result !== false;
            
        } catch (Exception $e) {
            Logger::error("Database health check failed", [
                'error' => $e->getMessage()
            ]);
            return false;
        }
    }
    
    /**
     * Health check: Espacio en disco
     */
    public static function checkDiskSpace() {
        $freeSpace = disk_free_space(__DIR__ . '/../../');
        $totalSpace = disk_total_space(__DIR__ . '/../../');
        
        if ($freeSpace === false || $totalSpace === false) {
            return false;
        }
        
        $freePercentage = ($freeSpace / $totalSpace) * 100;
        
        // Considerar crítico si queda menos del 10% de espacio libre
        return $freePercentage >= 10;
    }
    
    /**
     * Health check: Archivos críticos
     */
    public static function checkCriticalFiles() {
        $criticalFiles = [
            __DIR__ . '/../Utils/Logger.php',
            __DIR__ . '/../Security/CSRFProtection.php',
            __DIR__ . '/../Security/RateLimiter.php',
            __DIR__ . '/../../config/Database.php'
        ];
        
        foreach ($criticalFiles as $file) {
            if (!file_exists($file)) {
                return false;
            }
        }
        
        return true;
    }
    
    /**
     * Health check: Permisos de directorios
     */
    public static function checkDirectoryPermissions() {
        $directories = [
            __DIR__ . '/../../logs/',
            __DIR__ . '/../../backups/',
            __DIR__ . '/../../uploads/'
        ];
        
        foreach ($directories as $dir) {
            if (is_dir($dir)) {
                if (!is_writable($dir)) {
                    return false;
                }
            }
        }
        
        return true;
    }
    
    /**
     * Health check: Servicios externos
     */
    public static function checkExternalServices() {
        // Verificar conectividad básica
        $services = [
            'google.com' => 80,
            'mysql' => 3306
        ];
        
        foreach ($services as $host => $port) {
            $connection = @fsockopen($host, $port, $errno, $errstr, 5);
            if (!$connection) {
                return false;
            }
            fclose($connection);
        }
        
        return true;
    }
    
    /**
     * Obtener número de conexiones de base de datos
     */
    private static function getDatabaseConnections() {
        try {
            // Incluir la clase Database si no está disponible
            if (!class_exists('Database')) {
                require_once __DIR__ . '/../../config/Database.php';
            }
            
            $database = new Database();
            $db = $database->getConnection();
            
            if (!$db) {
                return 0;
            }
            
            $stmt = $db->prepare("SHOW STATUS LIKE 'Threads_connected'");
            $stmt->execute();
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            
            return $result ? (int)$result['Value'] : 0;
            
        } catch (Exception $e) {
            return 0;
        }
    }
    
    /**
     * Enviar alertas si es necesario
     */
    public static function sendAlertsIfNeeded($healthResults) {
        if ($healthResults['overall_status'] === 'critical') {
            // Enviar alerta crítica
            self::sendCriticalAlert($healthResults);
        }
    }
    
    /**
     * Enviar alerta crítica
     */
    private static function sendCriticalAlert($healthResults) {
        $adminEmail = 'admin@pizza4elements.com';
        $subject = "[Pizza4elements] Alerta Crítica del Sistema";
        
        $body = "Se han detectado problemas críticos en el sistema:\n\n";
        $body .= "Estado General: " . $healthResults['overall_status'] . "\n";
        $body .= "Fecha: " . $healthResults['timestamp'] . "\n\n";
        
        foreach ($healthResults['checks'] as $check => $result) {
            if ($result['status'] !== 'healthy') {
                $body .= "❌ {$check}: {$result['status']}\n";
            }
        }
        
        if (function_exists('mail')) {
            mail($adminEmail, $subject, $body);
        }
        
        Logger::critical("Critical system alert sent", $healthResults);
    }
    
    /**
     * Inicializar health checks por defecto
     */
    public static function initializeDefaultChecks() {
        self::registerCheck('database', [self::class, 'checkDatabase'], true);
        self::registerCheck('disk_space', [self::class, 'checkDiskSpace'], true);
        self::registerCheck('critical_files', [self::class, 'checkCriticalFiles'], true);
        self::registerCheck('directory_permissions', [self::class, 'checkDirectoryPermissions'], false);
        self::registerCheck('external_services', [self::class, 'checkExternalServices'], false);
    }
}
