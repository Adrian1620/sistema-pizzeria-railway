<?php
/**
 * Página de Monitoreo del Sistema
 * Solo accesible para administradores
 */

// Cargar autoloader
require_once __DIR__ . '/../src/Autoloader.php';

session_start();

// Verificar que el usuario sea administrador
if (!AdminMiddleware::esAdmin()) {
    header('Location: login.php');
    exit();
}

// Ejecutar health checks
HealthChecker::initializeDefaultChecks();
$healthResults = HealthChecker::runAllChecks();
$systemMetrics = HealthChecker::getSystemMetrics();
$appStats = HealthChecker::getApplicationStats();
$cacheStats = CacheManager::getStats();

// Obtener backups disponibles
$backupManager = new BackupManager();
$backups = $backupManager->listBackups();

// Obtener logs recientes
$logDir = Config::get('LOG_DIR');
$recentLogs = [];
if (is_dir($logDir)) {
    $logFiles = glob($logDir . '*.log');
    foreach ($logFiles as $file) {
        $recentLogs[] = [
            'name' => basename($file),
            'size' => filesize($file),
            'modified' => date('Y-m-d H:i:s', filemtime($file))
        ];
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo Config::get('APP_NAME'); ?> - Monitoreo del Sistema</title>
    <link rel="icon" href="<?php echo Config::image('logos/logo4.png'); ?>" type="image/x-icon">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
        }
        
        .container {
            max-width: 1200px;
            margin: 0 auto;
            background: rgba(255, 255, 255, 0.95);
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
        }
        
        .header {
            text-align: center;
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 2px solid #e0e0e0;
        }
        
        .header h1 {
            color: #333;
            margin-bottom: 10px;
        }
        
        .status-indicator {
            display: inline-block;
            padding: 5px 15px;
            border-radius: 20px;
            font-weight: bold;
            text-transform: uppercase;
        }
        
        .status-healthy {
            background: #d4edda;
            color: #155724;
        }
        
        .status-degraded {
            background: #fff3cd;
            color: #856404;
        }
        
        .status-critical {
            background: #f8d7da;
            color: #721c24;
        }
        
        .grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .card {
            background: white;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
            border-left: 4px solid #007bff;
        }
        
        .card h3 {
            color: #333;
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .metric {
            display: flex;
            justify-content: space-between;
            padding: 8px 0;
            border-bottom: 1px solid #f0f0f0;
        }
        
        .metric:last-child {
            border-bottom: none;
        }
        
        .metric-label {
            font-weight: 500;
            color: #666;
        }
        
        .metric-value {
            font-weight: bold;
            color: #333;
        }
        
        .health-check {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 10px;
            margin: 5px 0;
            border-radius: 5px;
            background: #f8f9fa;
        }
        
        .health-check.healthy {
            background: #d4edda;
            color: #155724;
        }
        
        .health-check.unhealthy {
            background: #f8d7da;
            color: #721c24;
        }
        
        .health-check.error {
            background: #f8d7da;
            color: #721c24;
        }
        
        .btn {
            display: inline-block;
            padding: 10px 20px;
            background: #007bff;
            color: white;
            text-decoration: none;
            border-radius: 5px;
            border: none;
            cursor: pointer;
            font-size: 14px;
            margin: 5px;
        }
        
        .btn:hover {
            background: #0056b3;
        }
        
        .btn-success {
            background: #28a745;
        }
        
        .btn-warning {
            background: #ffc107;
            color: #212529;
        }
        
        .btn-danger {
            background: #dc3545;
        }
        
        .log-entry {
            background: #f8f9fa;
            padding: 10px;
            margin: 5px 0;
            border-radius: 5px;
            font-family: monospace;
            font-size: 12px;
            border-left: 3px solid #007bff;
        }
        
        .refresh-btn {
            position: fixed;
            top: 20px;
            right: 20px;
            background: #28a745;
            color: white;
            border: none;
            border-radius: 50%;
            width: 50px;
            height: 50px;
            font-size: 18px;
            cursor: pointer;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.3);
        }
        
        .refresh-btn:hover {
            background: #218838;
        }
    </style>
</head>
<body>
    <button class="refresh-btn" onclick="location.reload()" title="Actualizar">
        <i class="fas fa-sync-alt"></i>
    </button>

    <div class="container">
        <div class="header">
            <h1><i class="fas fa-heartbeat"></i> Monitoreo del Sistema</h1>
            <p>Estado general: <span class="status-indicator status-<?php echo $healthResults['overall_status']; ?>">
                <?php echo ucfirst($healthResults['overall_status']); ?>
            </span></p>
            <p>Última actualización: <?php echo date('Y-m-d H:i:s'); ?></p>
        </div>

        <div class="grid">
            <!-- Health Checks -->
            <div class="card">
                <h3><i class="fas fa-heartbeat"></i> Health Checks</h3>
                <?php foreach ($healthResults['checks'] as $check => $result): ?>
                    <div class="health-check <?php echo $result['status']; ?>">
                        <span><?php echo ucfirst(str_replace('_', ' ', $check)); ?></span>
                        <span><?php echo ucfirst($result['status']); ?></span>
                    </div>
                <?php endforeach; ?>
            </div>

            <!-- Métricas del Sistema -->
            <div class="card">
                <h3><i class="fas fa-chart-line"></i> Métricas del Sistema</h3>
                <div class="metric">
                    <span class="metric-label">Memoria Actual</span>
                    <span class="metric-value"><?php echo round($systemMetrics['memory']['current'] / 1024 / 1024, 2); ?> MB</span>
                </div>
                <div class="metric">
                    <span class="metric-label">Memoria Pico</span>
                    <span class="metric-value"><?php echo round($systemMetrics['memory']['peak'] / 1024 / 1024, 2); ?> MB</span>
                </div>
                <div class="metric">
                    <span class="metric-label">Límite de Memoria</span>
                    <span class="metric-value"><?php echo $systemMetrics['memory']['limit']; ?></span>
                </div>
                <div class="metric">
                    <span class="metric-label">Espacio Libre</span>
                    <span class="metric-value"><?php echo round($systemMetrics['disk']['free_space'] / 1024 / 1024 / 1024, 2); ?> GB</span>
                </div>
                <div class="metric">
                    <span class="metric-label">Conexiones BD</span>
                    <span class="metric-value"><?php echo $systemMetrics['database']['active_connections']; ?></span>
                </div>
            </div>

            <!-- Estadísticas de Caché -->
            <div class="card">
                <h3><i class="fas fa-memory"></i> Caché</h3>
                <div class="metric">
                    <span class="metric-label">Archivos Válidos</span>
                    <span class="metric-value"><?php echo $cacheStats['valid_files']; ?></span>
                </div>
                <div class="metric">
                    <span class="metric-label">Archivos Expirados</span>
                    <span class="metric-value"><?php echo $cacheStats['expired_files']; ?></span>
                </div>
                <div class="metric">
                    <span class="metric-label">Tamaño Total</span>
                    <span class="metric-value"><?php echo $cacheStats['total_size_mb']; ?> MB</span>
                </div>
                <div class="metric">
                    <span class="metric-label">Total Archivos</span>
                    <span class="metric-value"><?php echo $cacheStats['total_files']; ?></span>
                </div>
                <button class="btn btn-warning" onclick="clearCache()">Limpiar Caché</button>
            </div>

            <!-- Backups -->
            <div class="card">
                <h3><i class="fas fa-database"></i> Backups</h3>
                <div class="metric">
                    <span class="metric-label">Total Backups</span>
                    <span class="metric-value"><?php echo count($backups); ?></span>
                </div>
                <?php if (!empty($backups)): ?>
                    <div class="metric">
                        <span class="metric-label">Último Backup</span>
                        <span class="metric-value"><?php echo $backups[0]['created']; ?></span>
                    </div>
                    <div class="metric">
                        <span class="metric-label">Tamaño Último</span>
                        <span class="metric-value"><?php echo round($backups[0]['size'] / 1024 / 1024, 2); ?> MB</span>
                    </div>
                <?php endif; ?>
                <button class="btn btn-success" onclick="createBackup()">Crear Backup</button>
            </div>

            <!-- Logs -->
            <div class="card">
                <h3><i class="fas fa-file-alt"></i> Logs del Sistema</h3>
                <div class="metric">
                    <span class="metric-label">Archivos de Log</span>
                    <span class="metric-value"><?php echo $appStats['log_files']; ?></span>
                </div>
                <div class="metric">
                    <span class="metric-label">Tamaño Total</span>
                    <span class="metric-value"><?php echo round($appStats['total_log_size'] / 1024 / 1024, 2); ?> MB</span>
                </div>
                <button class="btn btn-warning" onclick="cleanLogs()">Limpiar Logs</button>
            </div>

            <!-- Estadísticas de la Aplicación -->
            <div class="card">
                <h3><i class="fas fa-info-circle"></i> Estadísticas de la App</h3>
                <div class="metric">
                    <span class="metric-label">Usuarios Activos</span>
                    <span class="metric-value"><?php echo $appStats['active_users']; ?></span>
                </div>
                <div class="metric">
                    <span class="metric-label">Archivos de Backup</span>
                    <span class="metric-value"><?php echo $appStats['backup_files']; ?></span>
                </div>
                <div class="metric">
                    <span class="metric-label">Versión</span>
                    <span class="metric-value"><?php echo Config::get('APP_VERSION'); ?></span>
                </div>
                <div class="metric">
                    <span class="metric-label">Entorno</span>
                    <span class="metric-value"><?php echo Config::get('APP_ENV'); ?></span>
                </div>
            </div>
        </div>

        <!-- Logs Recientes -->
        <div class="card">
            <h3><i class="fas fa-list"></i> Logs Recientes</h3>
            <?php if (!empty($recentLogs)): ?>
                <?php foreach (array_slice($recentLogs, 0, 5) as $log): ?>
                    <div class="log-entry">
                        <strong><?php echo $log['name']; ?></strong> - 
                        Tamaño: <?php echo round($log['size'] / 1024, 2); ?> KB - 
                        Modificado: <?php echo $log['modified']; ?>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <p>No hay logs disponibles</p>
            <?php endif; ?>
        </div>
    </div>

    <script>
        function clearCache() {
            if (confirm('¿Estás seguro de que quieres limpiar el caché?')) {
                fetch('ajax/clear_cache.php', {method: 'POST'})
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            alert('Caché limpiado exitosamente');
                            location.reload();
                        } else {
                            alert('Error al limpiar el caché');
                        }
                    });
            }
        }

        function createBackup() {
            if (confirm('¿Crear backup de la base de datos?')) {
                fetch('ajax/create_backup.php', {method: 'POST'})
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            alert('Backup creado exitosamente');
                            location.reload();
                        } else {
                            alert('Error al crear el backup: ' + data.error);
                        }
                    });
            }
        }

        function cleanLogs() {
            if (confirm('¿Estás seguro de que quieres limpiar los logs antiguos?')) {
                fetch('ajax/clean_logs.php', {method: 'POST'})
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            alert('Logs limpiados exitosamente');
                            location.reload();
                        } else {
                            alert('Error al limpiar los logs');
                        }
                    });
            }
        }

        // Auto-refresh cada 5 minutos
        setTimeout(() => {
            location.reload();
        }, 300000);
    </script>
</body>
</html>
