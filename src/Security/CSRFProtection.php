<?php
/**
 * Sistema de Protección CSRF
 * Cumple con ISO/IEC 25010 - Seguridad
 */
class CSRFProtection {
    private static $tokenName = 'csrf_token';
    private static $tokenLength = 32;
    
    /**
     * Generar token CSRF
     */
    public static function generateToken() {
        if (!isset($_SESSION[self::$tokenName])) {
            $_SESSION[self::$tokenName] = bin2hex(random_bytes(self::$tokenLength));
        }
        return $_SESSION[self::$tokenName];
    }
    
    /**
     * Validar token CSRF
     */
    public static function validateToken($token = null) {
        if ($token === null) {
            $token = $_POST[self::$tokenName] ?? $_GET[self::$tokenName] ?? null;
        }
        
        if (!isset($_SESSION[self::$tokenName]) || !$token) {
            return false;
        }
        
        return hash_equals($_SESSION[self::$tokenName], $token);
    }
    
    /**
     * Generar campo hidden para formularios
     */
    public static function getTokenField() {
        $token = self::generateToken();
        return '<input type="hidden" name="' . self::$tokenName . '" value="' . htmlspecialchars($token) . '">';
    }
    
    /**
     * Verificar y procesar token CSRF
     */
    public static function verifyAndProcess() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST' || $_SERVER['REQUEST_METHOD'] === 'PUT' || $_SERVER['REQUEST_METHOD'] === 'DELETE') {
            if (!self::validateToken()) {
                Logger::security('CSRF token validation failed', [
                    'ip' => $_SERVER['REMOTE_ADDR'] ?? 'unknown',
                    'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'unknown',
                    'request_uri' => $_SERVER['REQUEST_URI'] ?? 'unknown'
                ]);
                
                http_response_code(403);
                die('Acceso denegado: Token CSRF inválido');
            }
        }
    }
    
    /**
     * Regenerar token (usar después de login)
     */
    public static function regenerateToken() {
        unset($_SESSION[self::$tokenName]);
        return self::generateToken();
    }
}
