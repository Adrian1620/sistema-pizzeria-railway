<?php
/**
 * Sistema de Logging Centralizado
 * Cumple con ISO/IEC 25010 - Confiabilidad
 */
class Logger {
    private static $instance = null;
    private $logDirectory;
    private $logLevel;
    
    const LEVEL_DEBUG = 1;
    const LEVEL_INFO = 2;
    const LEVEL_WARNING = 3;
    const LEVEL_ERROR = 4;
    const LEVEL_CRITICAL = 5;
    
    private function __construct() {
        $this->logDirectory = __DIR__ . '/../../logs/';
        $this->logLevel = self::LEVEL_INFO;
        
        // Crear directorio de logs si no existe
        if (!is_dir($this->logDirectory)) {
            mkdir($this->logDirectory, 0755, true);
        }
    }
    
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    /**
     * Log de información general
     */
    public static function info($message, $context = []) {
        self::getInstance()->log(self::LEVEL_INFO, $message, $context);
    }
    
    /**
     * Log de errores
     */
    public static function error($message, $context = []) {
        self::getInstance()->log(self::LEVEL_ERROR, $message, $context);
    }
    
    /**
     * Log de advertencias
     */
    public static function warning($message, $context = []) {
        self::getInstance()->log(self::LEVEL_WARNING, $message, $context);
    }
    
    /**
     * Log de errores críticos
     */
    public static function critical($message, $context = []) {
        self::getInstance()->log(self::LEVEL_CRITICAL, $message, $context);
    }
    
    /**
     * Log de debug (solo en desarrollo)
     */
    public static function debug($message, $context = []) {
        self::getInstance()->log(self::LEVEL_DEBUG, $message, $context);
    }
    
    /**
     * Log de auditoría para acciones de seguridad
     */
    public static function audit($action, $userId = null, $context = []) {
        $context['action'] = $action;
        $context['user_id'] = $userId;
        $context['ip'] = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        $context['user_agent'] = $_SERVER['HTTP_USER_AGENT'] ?? 'unknown';
        
        self::getInstance()->log(self::LEVEL_INFO, "AUDIT: {$action}", $context, 'audit.log');
    }
    
    /**
     * Log de seguridad
     */
    public static function security($message, $context = []) {
        $context['ip'] = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        $context['user_agent'] = $_SERVER['HTTP_USER_AGENT'] ?? 'unknown';
        
        self::getInstance()->log(self::LEVEL_WARNING, "SECURITY: {$message}", $context, 'security.log');
    }
    
    /**
     * Método principal de logging
     */
    private function log($level, $message, $context = [], $filename = null) {
        if ($level < $this->logLevel) {
            return;
        }
        
        $timestamp = date('Y-m-d H:i:s');
        $levelName = $this->getLevelName($level);
        $contextString = !empty($context) ? json_encode($context, JSON_UNESCAPED_UNICODE) : '';
        
        $logEntry = "[{$timestamp}] [{$levelName}] {$message}";
        if ($contextString) {
            $logEntry .= " | Context: {$contextString}";
        }
        $logEntry .= PHP_EOL;
        
        // Determinar archivo de log
        if ($filename === null) {
            $filename = 'application_' . date('Y-m-d') . '.log';
        }
        
        $logFile = $this->logDirectory . $filename;
        
        // Rotar logs si son muy grandes (>10MB)
        if (file_exists($logFile) && filesize($logFile) > 10 * 1024 * 1024) {
            $this->rotateLog($logFile);
        }
        
        // Escribir al archivo de log
        file_put_contents($logFile, $logEntry, FILE_APPEND | LOCK_EX);
        
        // Para errores críticos, también enviar por email (si está configurado)
        if ($level >= self::LEVEL_CRITICAL && function_exists('mail')) {
            $this->sendCriticalAlert($levelName, $message, $context);
        }
    }
    
    /**
     * Rotar archivos de log
     */
    private function rotateLog($logFile) {
        $backupFile = $logFile . '.' . date('Y-m-d-H-i-s') . '.bak';
        rename($logFile, $backupFile);
        
        // Mantener solo los últimos 10 archivos de backup
        $files = glob($logFile . '.*.bak');
        if (count($files) > 10) {
            sort($files);
            for ($i = 0; $i < count($files) - 10; $i++) {
                unlink($files[$i]);
            }
        }
    }
    
    /**
     * Obtener nombre del nivel
     */
    private function getLevelName($level) {
        $levels = [
            self::LEVEL_DEBUG => 'DEBUG',
            self::LEVEL_INFO => 'INFO',
            self::LEVEL_WARNING => 'WARNING',
            self::LEVEL_ERROR => 'ERROR',
            self::LEVEL_CRITICAL => 'CRITICAL'
        ];
        
        return $levels[$level] ?? 'UNKNOWN';
    }
    
    /**
     * Enviar alerta crítica por email
     */
    private function sendCriticalAlert($level, $message, $context) {
        $adminEmail = 'admin@pizza4elements.com'; // Configurar email del administrador
        $subject = "[Pizza4elements] Error Crítico - {$level}";
        $body = "Error crítico detectado en Pizza4elements:\n\n";
        $body .= "Nivel: {$level}\n";
        $body .= "Mensaje: {$message}\n";
        $body .= "Contexto: " . json_encode($context, JSON_PRETTY_PRINT) . "\n";
        $body .= "Fecha: " . date('Y-m-d H:i:s') . "\n";
        $body .= "IP: " . ($_SERVER['REMOTE_ADDR'] ?? 'unknown') . "\n";
        
        mail($adminEmail, $subject, $body);
    }
    
    /**
     * Limpiar logs antiguos (ejecutar diariamente)
     */
    public static function cleanOldLogs($days = 30) {
        $logDir = __DIR__ . '/../../logs/';
        $files = glob($logDir . '*.log*');
        
        foreach ($files as $file) {
            if (filemtime($file) < (time() - ($days * 24 * 60 * 60))) {
                unlink($file);
            }
        }
    }
}
