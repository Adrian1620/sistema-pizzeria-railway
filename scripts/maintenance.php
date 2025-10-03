<?php
/**
 * Script de Mantenimiento Automático
 * Ejecutar diariamente para mantener el sistema optimizado
 */

// Evitar validación automática de configuración
define('SKIP_CONFIG_VALIDATION', true);

require_once __DIR__ . '/../src/Autoloader.php';
require_once __DIR__ . '/../src/Utils/Logger.php';
require_once __DIR__ . '/../src/Utils/CacheManager.php';
require_once __DIR__ . '/../src/Utils/BackupManager.php';
require_once __DIR__ . '/../src/Security/RateLimiter.php';
require_once __DIR__ . '/../src/Monitoring/HealthChecker.php';

echo "🔧 Iniciando mantenimiento del sistema...\n";

try {
    // 1. Limpiar logs antiguos
    echo "📝 Limpiando logs antiguos...\n";
    Logger::cleanOldLogs(Config::get('LOG_RETENTION_DAYS', 30));
    echo "✅ Logs limpiados\n";
    
    // 2. Limpiar caché expirado
    echo "🗂️  Limpiando caché expirado...\n";
    $cleaned = CacheManager::cleanExpired();
    echo "✅ Caché limpiado: {$cleaned} archivos\n";
    
    // 3. Limpiar intentos de login antiguos
    echo "🔒 Limpiando intentos de login antiguos...\n";
    RateLimiter::cleanOldAttempts();
    echo "✅ Intentos de login limpiados\n";
    
    // 4. Ejecutar health checks
    echo "🏥 Ejecutando health checks...\n";
    HealthChecker::initializeDefaultChecks();
    $healthResults = HealthChecker::runAllChecks();
    
    if ($healthResults['overall_status'] === 'healthy') {
        echo "✅ Sistema saludable\n";
    } elseif ($healthResults['overall_status'] === 'degraded') {
        echo "⚠️  Sistema degradado\n";
    } else {
        echo "❌ Sistema crítico\n";
        HealthChecker::sendAlertsIfNeeded($healthResults);
    }
    
    // 5. Crear backup automático
    echo "💾 Creando backup automático...\n";
    try {
        $backupManager = new BackupManager();
        $backupFile = $backupManager->createDatabaseBackup();
        echo "✅ Backup creado: " . basename($backupFile) . "\n";
        
        // Crear backup de archivos una vez por semana
        if (date('N') == 1) { // Lunes
            $filesBackup = $backupManager->createFilesBackup();
            echo "✅ Backup de archivos creado: " . basename($filesBackup) . "\n";
        }
        
    } catch (Exception $e) {
        echo "❌ Error creando backup: " . $e->getMessage() . "\n";
        Logger::error("Automatic backup failed", [
            'error' => $e->getMessage()
        ]);
    }
    
    // 6. Obtener estadísticas del sistema
    echo "📊 Generando estadísticas...\n";
    $systemMetrics = HealthChecker::getSystemMetrics();
    $appStats = HealthChecker::getApplicationStats();
    $cacheStats = CacheManager::getStats();
    
    Logger::info("Daily maintenance completed", [
        'system_metrics' => $systemMetrics,
        'app_stats' => $appStats,
        'cache_stats' => $cacheStats,
        'health_status' => $healthResults['overall_status']
    ]);
    
    echo "\n📈 Estadísticas del sistema:\n";
    echo "💾 Memoria usada: " . round($systemMetrics['memory']['current'] / 1024 / 1024, 2) . " MB\n";
    echo "💽 Memoria pico: " . round($systemMetrics['memory']['peak'] / 1024 / 1024, 2) . " MB\n";
    echo "🗂️  Archivos en caché: " . $cacheStats['valid_files'] . "\n";
    echo "📁 Tamaño del caché: " . $cacheStats['total_size_mb'] . " MB\n";
    echo "📝 Archivos de log: " . $appStats['log_files'] . "\n";
    echo "💾 Archivos de backup: " . $appStats['backup_files'] . "\n";
    
    echo "\n🎉 ¡Mantenimiento completado exitosamente!\n";
    
} catch (Exception $e) {
    echo "💥 Error durante el mantenimiento: " . $e->getMessage() . "\n";
    Logger::critical("Maintenance script failed", [
        'error' => $e->getMessage()
    ]);
    exit(1);
}
