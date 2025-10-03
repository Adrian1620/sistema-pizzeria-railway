<?php
/**
 * Sistema de Rate Limiting
 * Cumple con ISO/IEC 25010 - Seguridad
 */
class RateLimiter {
    private static $attemptsFile;
    private static $maxAttempts = 5;
    private static $lockoutTime = 900; // 15 minutos
    
    public static function init() {
        self::$attemptsFile = __DIR__ . '/../../logs/login_attempts.json';
        
        // Crear directorio si no existe
        $logDir = dirname(self::$attemptsFile);
        if (!is_dir($logDir)) {
            mkdir($logDir, 0755, true);
        }
    }
    
    /**
     * Verificar si la IP está bloqueada
     */
    public static function isBlocked($ip = null) {
        if ($ip === null) {
            $ip = self::getClientIP();
        }
        
        $attempts = self::getAttempts($ip);
        
        if (count($attempts) >= self::$maxAttempts) {
            $lastAttempt = end($attempts);
            $timeSinceLastAttempt = time() - $lastAttempt;
            
            if ($timeSinceLastAttempt < self::$lockoutTime) {
                Logger::security("IP blocked due to too many login attempts", [
                    'ip' => $ip,
                    'attempts' => count($attempts),
                    'time_remaining' => self::$lockoutTime - $timeSinceLastAttempt
                ]);
                
                return true;
            } else {
                // Tiempo de bloqueo expirado, limpiar intentos
                self::clearAttempts($ip);
                return false;
            }
        }
        
        return false;
    }
    
    /**
     * Registrar intento de login fallido
     */
    public static function recordFailedAttempt($ip = null) {
        if ($ip === null) {
            $ip = self::getClientIP();
        }
        
        $attempts = self::getAttempts($ip);
        $attempts[] = time();
        
        // Mantener solo los últimos intentos
        if (count($attempts) > self::$maxAttempts) {
            $attempts = array_slice($attempts, -self::$maxAttempts);
        }
        
        self::saveAttempts($ip, $attempts);
        
        Logger::security("Failed login attempt recorded", [
            'ip' => $ip,
            'total_attempts' => count($attempts)
        ]);
    }
    
    /**
     * Limpiar intentos después de login exitoso
     */
    public static function clearAttempts($ip = null) {
        if ($ip === null) {
            $ip = self::getClientIP();
        }
        
        self::saveAttempts($ip, []);
    }
    
    /**
     * Obtener IP del cliente
     */
    private static function getClientIP() {
        $ipKeys = ['HTTP_CLIENT_IP', 'HTTP_X_FORWARDED_FOR', 'REMOTE_ADDR'];
        
        foreach ($ipKeys as $key) {
            if (!empty($_SERVER[$key])) {
                $ip = $_SERVER[$key];
                if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                    return $ip;
                }
            }
        }
        
        return $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    }
    
    /**
     * Obtener intentos de una IP
     */
    private static function getAttempts($ip) {
        if (!file_exists(self::$attemptsFile)) {
            return [];
        }
        
        $data = json_decode(file_get_contents(self::$attemptsFile), true);
        return $data[$ip] ?? [];
    }
    
    /**
     * Guardar intentos de una IP
     */
    private static function saveAttempts($ip, $attempts) {
        $data = [];
        
        if (file_exists(self::$attemptsFile)) {
            $data = json_decode(file_get_contents(self::$attemptsFile), true) ?? [];
        }
        
        $data[$ip] = $attempts;
        file_put_contents(self::$attemptsFile, json_encode($data), LOCK_EX);
    }
    
    /**
     * Limpiar intentos antiguos (ejecutar periódicamente)
     */
    public static function cleanOldAttempts() {
        if (!file_exists(self::$attemptsFile)) {
            return;
        }
        
        $data = json_decode(file_get_contents(self::$attemptsFile), true) ?? [];
        $currentTime = time();
        
        foreach ($data as $ip => $attempts) {
            // Filtrar intentos más antiguos que el tiempo de bloqueo
            $data[$ip] = array_filter($attempts, function($attempt) use ($currentTime) {
                return ($currentTime - $attempt) < self::$lockoutTime;
            });
            
            // Eliminar IPs sin intentos
            if (empty($data[$ip])) {
                unset($data[$ip]);
            }
        }
        
        file_put_contents(self::$attemptsFile, json_encode($data), LOCK_EX);
    }
    
    /**
     * Obtener tiempo restante de bloqueo
     */
    public static function getRemainingBlockTime($ip = null) {
        if ($ip === null) {
            $ip = self::getClientIP();
        }
        
        $attempts = self::getAttempts($ip);
        
        if (count($attempts) >= self::$maxAttempts) {
            $lastAttempt = end($attempts);
            $remaining = self::$lockoutTime - (time() - $lastAttempt);
            return max(0, $remaining);
        }
        
        return 0;
    }
}

// Inicializar
RateLimiter::init();
