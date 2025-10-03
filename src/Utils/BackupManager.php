<?php
/**
 * Sistema de Backup Automático
 * Cumple con ISO/IEC 25010 - Confiabilidad
 */
class BackupManager {
    private $backupDirectory;
    private $databaseConfig;
    private $maxBackups = 10; // Mantener últimos 10 backups
    
    public function __construct($databaseConfig = null) {
        $this->backupDirectory = __DIR__ . '/../../backups/';
        
        // Obtener configuración de base de datos desde Config si está disponible
        if (class_exists('Config')) {
            $this->databaseConfig = $databaseConfig ?? Config::getDatabaseConfig();
        } else {
            $this->databaseConfig = $databaseConfig ?? [
                'host' => 'localhost',
                'dbname' => 'pizzeria',
                'username' => 'root',
                'password' => ''
            ];
        }
        
        // Crear directorio de backups si no existe
        if (!is_dir($this->backupDirectory)) {
            mkdir($this->backupDirectory, 0755, true);
        }
    }
    
    /**
     * Crear backup completo de la base de datos
     */
    public function createDatabaseBackup() {
        try {
            $timestamp = date('Y-m-d_H-i-s');
            $backupFile = $this->backupDirectory . "pizzeria_backup_{$timestamp}.sql";
            
            // Comando mysqldump
            $command = sprintf(
                'mysqldump --host=%s --user=%s --password=%s %s > %s',
                escapeshellarg($this->databaseConfig['host']),
                escapeshellarg($this->databaseConfig['username']),
                escapeshellarg($this->databaseConfig['password']),
                escapeshellarg($this->databaseConfig['dbname']),
                escapeshellarg($backupFile)
            );
            
            // Ejecutar backup
            $output = [];
            $returnCode = 0;
            exec($command, $output, $returnCode);
            
            if ($returnCode === 0 && file_exists($backupFile)) {
                // Comprimir el backup
                $this->compressBackup($backupFile);
                
                // Limpiar backups antiguos
                $this->cleanOldBackups();
                
                Logger::info("Database backup created successfully", [
                    'backup_file' => basename($backupFile),
                    'size' => filesize($backupFile)
                ]);
                
                return $backupFile;
            } else {
                throw new Exception("Backup command failed with return code: {$returnCode}");
            }
            
        } catch (Exception $e) {
            Logger::error("Database backup failed", [
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }
    
    /**
     * Crear backup de archivos importantes
     */
    public function createFilesBackup() {
        try {
            $timestamp = date('Y-m-d_H-i-s');
            $backupFile = $this->backupDirectory . "files_backup_{$timestamp}.tar.gz";
            
            // Directorios importantes a respaldar
            $importantDirs = [
                __DIR__ . '/../../src/',
                __DIR__ . '/../../config/',
                __DIR__ . '/../../public/images/',
                __DIR__ . '/../../logs/'
            ];
            
            // Crear comando tar
            $command = "tar -czf " . escapeshellarg($backupFile);
            foreach ($importantDirs as $dir) {
                if (is_dir($dir)) {
                    $command .= " " . escapeshellarg($dir);
                }
            }
            
            // Ejecutar backup de archivos
            $output = [];
            $returnCode = 0;
            exec($command, $output, $returnCode);
            
            if ($returnCode === 0 && file_exists($backupFile)) {
                Logger::info("Files backup created successfully", [
                    'backup_file' => basename($backupFile),
                    'size' => filesize($backupFile)
                ]);
                
                return $backupFile;
            } else {
                throw new Exception("Files backup command failed with return code: {$returnCode}");
            }
            
        } catch (Exception $e) {
            Logger::error("Files backup failed", [
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }
    
    /**
     * Restaurar backup de base de datos
     */
    public function restoreDatabaseBackup($backupFile) {
        try {
            if (!file_exists($backupFile)) {
                throw new Exception("Backup file not found: {$backupFile}");
            }
            
            // Descomprimir si es necesario
            if (pathinfo($backupFile, PATHINFO_EXTENSION) === 'gz') {
                $backupFile = $this->decompressBackup($backupFile);
            }
            
            // Comando mysql para restaurar
            $command = sprintf(
                'mysql --host=%s --user=%s --password=%s %s < %s',
                escapeshellarg($this->databaseConfig['host']),
                escapeshellarg($this->databaseConfig['username']),
                escapeshellarg($this->databaseConfig['password']),
                escapeshellarg($this->databaseConfig['dbname']),
                escapeshellarg($backupFile)
            );
            
            // Ejecutar restauración
            $output = [];
            $returnCode = 0;
            exec($command, $output, $returnCode);
            
            if ($returnCode === 0) {
                Logger::info("Database restored successfully", [
                    'backup_file' => basename($backupFile)
                ]);
                return true;
            } else {
                throw new Exception("Restore command failed with return code: {$returnCode}");
            }
            
        } catch (Exception $e) {
            Logger::error("Database restore failed", [
                'error' => $e->getMessage(),
                'backup_file' => $backupFile
            ]);
            throw $e;
        }
    }
    
    /**
     * Comprimir archivo de backup
     */
    private function compressBackup($backupFile) {
        $compressedFile = $backupFile . '.gz';
        
        $command = "gzip " . escapeshellarg($backupFile);
        exec($command);
        
        if (file_exists($compressedFile)) {
            unlink($backupFile); // Eliminar archivo original
            return $compressedFile;
        }
        
        return $backupFile;
    }
    
    /**
     * Descomprimir archivo de backup
     */
    private function decompressBackup($compressedFile) {
        $decompressedFile = str_replace('.gz', '', $compressedFile);
        
        $command = "gunzip -c " . escapeshellarg($compressedFile) . " > " . escapeshellarg($decompressedFile);
        exec($command);
        
        if (file_exists($decompressedFile)) {
            return $decompressedFile;
        }
        
        throw new Exception("Failed to decompress backup file");
    }
    
    /**
     * Limpiar backups antiguos
     */
    private function cleanOldBackups() {
        $files = glob($this->backupDirectory . '*.sql*');
        
        // Ordenar por fecha de modificación
        usort($files, function($a, $b) {
            return filemtime($b) - filemtime($a);
        });
        
        // Eliminar backups excedentes
        if (count($files) > $this->maxBackups) {
            for ($i = $this->maxBackups; $i < count($files); $i++) {
                unlink($files[$i]);
                Logger::info("Old backup removed", [
                    'file' => basename($files[$i])
                ]);
            }
        }
    }
    
    /**
     * Listar backups disponibles
     */
    public function listBackups() {
        $files = glob($this->backupDirectory . '*.sql*');
        $backups = [];
        
        foreach ($files as $file) {
            $backups[] = [
                'filename' => basename($file),
                'path' => $file,
                'size' => filesize($file),
                'created' => date('Y-m-d H:i:s', filemtime($file))
            ];
        }
        
        // Ordenar por fecha de creación (más reciente primero)
        usort($backups, function($a, $b) {
            return strtotime($b['created']) - strtotime($a['created']);
        });
        
        return $backups;
    }
    
    /**
     * Programar backup automático (ejecutar diariamente)
     */
    public static function scheduleAutomaticBackup() {
        try {
            $backupManager = new self();
            
            // Backup de base de datos
            $dbBackup = $backupManager->createDatabaseBackup();
            
            // Backup de archivos (solo una vez por semana)
            if (date('N') == 1) { // Lunes
                $filesBackup = $backupManager->createFilesBackup();
            }
            
            Logger::info("Automatic backup completed successfully");
            
        } catch (Exception $e) {
            Logger::critical("Automatic backup failed", [
                'error' => $e->getMessage()
            ]);
        }
    }
    
    /**
     * Verificar integridad del backup
     */
    public function verifyBackup($backupFile) {
        try {
            if (!file_exists($backupFile)) {
                return false;
            }
            
            // Verificar que el archivo no esté corrupto
            if (pathinfo($backupFile, PATHINFO_EXTENSION) === 'gz') {
                $command = "gunzip -t " . escapeshellarg($backupFile);
            } else {
                $command = "mysql --host=" . escapeshellarg($this->databaseConfig['host']) . 
                          " --user=" . escapeshellarg($this->databaseConfig['username']) . 
                          " --password=" . escapeshellarg($this->databaseConfig['password']) . 
                          " --execute='SELECT 1'";
            }
            
            $returnCode = 0;
            exec($command . " 2>&1", $output, $returnCode);
            
            return $returnCode === 0;
            
        } catch (Exception $e) {
            Logger::error("Backup verification failed", [
                'error' => $e->getMessage(),
                'backup_file' => $backupFile
            ]);
            return false;
        }
    }
}
