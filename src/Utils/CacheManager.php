<?php
/**
 * Sistema de Gestión de Caché
 * Cumple con ISO/IEC 25010 - Rendimiento
 */
class CacheManager {
    private static $cacheDirectory;
    private static $defaultTTL = 3600; // 1 hora por defecto
    
    public static function init() {
        self::$cacheDirectory = __DIR__ . '/../../cache/';
        
        // Crear directorio de caché si no existe
        if (!is_dir(self::$cacheDirectory)) {
            mkdir(self::$cacheDirectory, 0755, true);
        }
    }
    
    /**
     * Almacenar datos en caché
     */
    public static function set($key, $data, $ttl = null) {
        if ($ttl === null) {
            $ttl = self::$defaultTTL;
        }
        
        $cacheFile = self::getCacheFilePath($key);
        $cacheData = [
            'data' => $data,
            'expires' => time() + $ttl,
            'created' => time()
        ];
        
        $result = file_put_contents($cacheFile, serialize($cacheData), LOCK_EX);
        
        if ($result !== false) {
            Logger::debug("Cache set", [
                'key' => $key,
                'ttl' => $ttl,
                'size' => strlen(serialize($data))
            ]);
            return true;
        }
        
        return false;
    }
    
    /**
     * Obtener datos del caché
     */
    public static function get($key, $default = null) {
        $cacheFile = self::getCacheFilePath($key);
        
        if (!file_exists($cacheFile)) {
            return $default;
        }
        
        $content = file_get_contents($cacheFile);
        if ($content === false) {
            return $default;
        }
        
        $cacheData = unserialize($content);
        if ($cacheData === false) {
            unlink($cacheFile); // Eliminar archivo corrupto
            return $default;
        }
        
        // Verificar si ha expirado
        if (time() > $cacheData['expires']) {
            unlink($cacheFile);
            return $default;
        }
        
        Logger::debug("Cache hit", [
            'key' => $key,
            'age' => time() - $cacheData['created']
        ]);
        
        return $cacheData['data'];
    }
    
    /**
     * Eliminar del caché
     */
    public static function delete($key) {
        $cacheFile = self::getCacheFilePath($key);
        
        if (file_exists($cacheFile)) {
            $result = unlink($cacheFile);
            if ($result) {
                Logger::debug("Cache deleted", ['key' => $key]);
            }
            return $result;
        }
        
        return true;
    }
    
    /**
     * Limpiar caché completo
     */
    public static function clear() {
        $files = glob(self::$cacheDirectory . '*');
        $deleted = 0;
        
        foreach ($files as $file) {
            if (is_file($file)) {
                if (unlink($file)) {
                    $deleted++;
                }
            }
        }
        
        Logger::info("Cache cleared", ['deleted_files' => $deleted]);
        return $deleted;
    }
    
    /**
     * Limpiar caché expirado
     */
    public static function cleanExpired() {
        $files = glob(self::$cacheDirectory . '*');
        $cleaned = 0;
        
        foreach ($files as $file) {
            if (is_file($file)) {
                $content = file_get_contents($file);
                if ($content !== false) {
                    $cacheData = unserialize($content);
                    if ($cacheData !== false && time() > $cacheData['expires']) {
                        if (unlink($file)) {
                            $cleaned++;
                        }
                    }
                }
            }
        }
        
        if ($cleaned > 0) {
            Logger::info("Expired cache cleaned", ['cleaned_files' => $cleaned]);
        }
        
        return $cleaned;
    }
    
    /**
     * Verificar si existe en caché
     */
    public static function has($key) {
        $cacheFile = self::getCacheFilePath($key);
        
        if (!file_exists($cacheFile)) {
            return false;
        }
        
        $content = file_get_contents($cacheFile);
        if ($content === false) {
            return false;
        }
        
        $cacheData = unserialize($content);
        if ($cacheData === false) {
            return false;
        }
        
        // Verificar si ha expirado
        if (time() > $cacheData['expires']) {
            unlink($cacheFile);
            return false;
        }
        
        return true;
    }
    
    /**
     * Obtener estadísticas del caché
     */
    public static function getStats() {
        $files = glob(self::$cacheDirectory . '*');
        $totalFiles = count($files);
        $totalSize = 0;
        $expiredFiles = 0;
        $validFiles = 0;
        
        foreach ($files as $file) {
            if (is_file($file)) {
                $totalSize += filesize($file);
                
                $content = file_get_contents($file);
                if ($content !== false) {
                    $cacheData = unserialize($content);
                    if ($cacheData !== false) {
                        if (time() > $cacheData['expires']) {
                            $expiredFiles++;
                        } else {
                            $validFiles++;
                        }
                    }
                }
            }
        }
        
        return [
            'total_files' => $totalFiles,
            'valid_files' => $validFiles,
            'expired_files' => $expiredFiles,
            'total_size' => $totalSize,
            'total_size_mb' => round($totalSize / 1024 / 1024, 2)
        ];
    }
    
    /**
     * Obtener ruta del archivo de caché
     */
    private static function getCacheFilePath($key) {
        $hash = md5($key);
        return self::$cacheDirectory . $hash . '.cache';
    }
    
    /**
     * Caché con callback (patrón memoization)
     */
    public static function remember($key, $callback, $ttl = null) {
        $cached = self::get($key);
        
        if ($cached !== null) {
            return $cached;
        }
        
        $result = call_user_func($callback);
        self::set($key, $result, $ttl);
        
        return $result;
    }
    
    /**
     * Invalidar caché por patrón
     */
    public static function invalidatePattern($pattern) {
        $files = glob(self::$cacheDirectory . '*');
        $invalidated = 0;
        
        foreach ($files as $file) {
            if (is_file($file)) {
                $content = file_get_contents($file);
                if ($content !== false) {
                    $cacheData = unserialize($content);
                    if ($cacheData !== false && isset($cacheData['key']) && fnmatch($pattern, $cacheData['key'])) {
                        if (unlink($file)) {
                            $invalidated++;
                        }
                    }
                }
            }
        }
        
        Logger::info("Cache invalidated by pattern", [
            'pattern' => $pattern,
            'invalidated_files' => $invalidated
        ]);
        
        return $invalidated;
    }
    
    /**
     * Caché de consultas de base de datos
     */
    public static function cacheQuery($query, $params = [], $ttl = 1800) {
        $cacheKey = 'query_' . md5($query . serialize($params));
        
        return self::remember($cacheKey, function() use ($query, $params) {
            try {
                // Incluir la clase Database si no está disponible
                if (!class_exists('Database')) {
                    require_once __DIR__ . '/../../config/Database.php';
                }
                
                $database = new Database();
                $db = $database->getConnection();
                
                $stmt = $db->prepare($query);
                $stmt->execute($params);
                
                return $stmt->fetchAll(PDO::FETCH_ASSOC);
                
            } catch (Exception $e) {
                Logger::error("Cached query failed", [
                    'query' => $query,
                    'params' => $params,
                    'error' => $e->getMessage()
                ]);
                return [];
            }
        }, $ttl);
    }
}

// Inicializar el sistema de caché
CacheManager::init();
