<?php
/**
 * Validador de Entrada Robusto
 * Cumple con ISO/IEC 25010 - Seguridad y Confiabilidad
 */
class InputValidator {
    
    /**
     * Validar y sanitizar string
     */
    public static function validateString($input, $minLength = 1, $maxLength = 255, $allowHtml = false) {
        if (!is_string($input)) {
            return false;
        }
        
        $length = mb_strlen($input);
        if ($length < $minLength || $length > $maxLength) {
            return false;
        }
        
        if (!$allowHtml) {
            $input = htmlspecialchars($input, ENT_QUOTES, 'UTF-8');
        }
        
        return trim($input);
    }
    
    /**
     * Validar email
     */
    public static function validateEmail($email) {
        if (!is_string($email)) {
            return false;
        }
        
        $email = filter_var($email, FILTER_SANITIZE_EMAIL);
        return filter_var($email, FILTER_VALIDATE_EMAIL);
    }
    
    /**
     * Validar número entero
     */
    public static function validateInteger($input, $min = null, $max = null) {
        if (!is_numeric($input)) {
            return false;
        }
        
        $value = (int)$input;
        
        if ($min !== null && $value < $min) {
            return false;
        }
        
        if ($max !== null && $value > $max) {
            return false;
        }
        
        return $value;
    }
    
    /**
     * Validar número decimal
     */
    public static function validateDecimal($input, $min = null, $max = null, $decimals = 2) {
        if (!is_numeric($input)) {
            return false;
        }
        
        $value = (float)$input;
        
        if ($min !== null && $value < $min) {
            return false;
        }
        
        if ($max !== null && $value > $max) {
            return false;
        }
        
        return round($value, $decimals);
    }
    
    /**
     * Validar fecha
     */
    public static function validateDate($input, $format = 'Y-m-d') {
        if (!is_string($input)) {
            return false;
        }
        
        $date = DateTime::createFromFormat($format, $input);
        return $date && $date->format($format) === $input;
    }
    
    /**
     * Validar teléfono
     */
    public static function validatePhone($phone) {
        if (!is_string($phone)) {
            return false;
        }
        
        // Remover caracteres no numéricos
        $phone = preg_replace('/[^0-9+]/', '', $phone);
        
        // Validar formato básico (8-15 dígitos)
        if (strlen($phone) < 8 || strlen($phone) > 15) {
            return false;
        }
        
        return $phone;
    }
    
    /**
     * Validar contraseña
     */
    public static function validatePassword($password) {
        if (!is_string($password)) {
            return false;
        }
        
        $length = strlen($password);
        if ($length < 8 || $length > 128) {
            return false;
        }
        
        // Al menos una letra minúscula
        if (!preg_match('/[a-z]/', $password)) {
            return false;
        }
        
        // Al menos una letra mayúscula
        if (!preg_match('/[A-Z]/', $password)) {
            return false;
        }
        
        // Al menos un número
        if (!preg_match('/[0-9]/', $password)) {
            return false;
        }
        
        return true;
    }
    
    /**
     * Validar username
     */
    public static function validateUsername($username) {
        if (!is_string($username)) {
            return false;
        }
        
        $length = strlen($username);
        if ($length < 3 || $length > 50) {
            return false;
        }
        
        // Solo letras, números, guiones y guiones bajos
        if (!preg_match('/^[a-zA-Z0-9_-]+$/', $username)) {
            return false;
        }
        
        return strtolower($username);
    }
    
    /**
     * Validar rol
     */
    public static function validateRole($role) {
        $validRoles = ['admin', 'empleado', 'gerente'];
        return in_array($role, $validRoles) ? $role : false;
    }
    
    /**
     * Validar método de pago
     */
    public static function validatePaymentMethod($method) {
        $validMethods = ['Efectivo', 'Tarjeta', 'Transferencia'];
        return in_array($method, $validMethods) ? $method : false;
    }
    
    /**
     * Sanitizar entrada para SQL (adicional a prepared statements)
     */
    public static function sanitizeForSQL($input) {
        if (!is_string($input)) {
            return '';
        }
        
        // Remover caracteres peligrosos
        $dangerous = ['<script', '</script', 'javascript:', 'vbscript:', 'onload=', 'onerror='];
        $input = str_ireplace($dangerous, '', $input);
        
        return trim($input);
    }
    
    /**
     * Validar array de datos
     */
    public static function validateArray($data, $rules) {
        $result = [];
        $errors = [];
        
        foreach ($rules as $field => $rule) {
            $value = $data[$field] ?? null;
            
            switch ($rule['type']) {
                case 'string':
                    $validated = self::validateString($value, $rule['min'] ?? 1, $rule['max'] ?? 255);
                    break;
                case 'email':
                    $validated = self::validateEmail($value);
                    break;
                case 'integer':
                    $validated = self::validateInteger($value, $rule['min'] ?? null, $rule['max'] ?? null);
                    break;
                case 'decimal':
                    $validated = self::validateDecimal($value, $rule['min'] ?? null, $rule['max'] ?? null, $rule['decimals'] ?? 2);
                    break;
                case 'date':
                    $validated = self::validateDate($value, $rule['format'] ?? 'Y-m-d');
                    break;
                case 'phone':
                    $validated = self::validatePhone($value);
                    break;
                case 'password':
                    $validated = self::validatePassword($value);
                    break;
                case 'username':
                    $validated = self::validateUsername($value);
                    break;
                case 'role':
                    $validated = self::validateRole($value);
                    break;
                default:
                    $validated = false;
            }
            
            if ($validated === false && !empty($value)) {
                $errors[$field] = "Campo {$field} no es válido";
            } else {
                $result[$field] = $validated;
            }
        }
        
        return ['data' => $result, 'errors' => $errors];
    }
    
    /**
     * Validar archivo subido
     */
    public static function validateUploadedFile($file, $allowedTypes = [], $maxSize = 5242880) { // 5MB por defecto
        if (!isset($file['error']) || $file['error'] !== UPLOAD_ERR_OK) {
            return false;
        }
        
        if ($file['size'] > $maxSize) {
            return false;
        }
        
        if (!empty($allowedTypes)) {
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mimeType = finfo_file($finfo, $file['tmp_name']);
            finfo_close($finfo);
            
            if (!in_array($mimeType, $allowedTypes)) {
                return false;
            }
        }
        
        return true;
    }
}
