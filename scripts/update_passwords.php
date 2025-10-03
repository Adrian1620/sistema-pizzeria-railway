<?php
/**
 * Script para actualizar contraseñas existentes con hash
 * Ejecutar una sola vez para migrar contraseñas de texto plano a hash
 */

// Evitar validación automática de configuración
define('SKIP_CONFIG_VALIDATION', true);

require_once __DIR__ . '/../src/Autoloader.php';

echo "🔄 Iniciando actualización de contraseñas...\n";

try {
    $database = new Database();
    $db = $database->getConnection();
    
    if (!$db) {
        throw new Exception("No se pudo conectar a la base de datos");
    }
    
    // Obtener todos los usuarios con contraseñas en texto plano
    $query = "SELECT UserID, username, password FROM users WHERE password NOT LIKE '$2y$%'";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "📊 Encontrados " . count($users) . " usuarios para actualizar\n";
    
    if (empty($users)) {
        echo "✅ Todas las contraseñas ya están hasheadas\n";
        exit(0);
    }
    
    $updated = 0;
    $errors = 0;
    
    foreach ($users as $user) {
        try {
            // Hash de la contraseña actual
            $hashedPassword = password_hash($user['password'], PASSWORD_DEFAULT);
            
            // Actualizar en la base de datos
            $updateQuery = "UPDATE users SET password = :password WHERE UserID = :user_id";
            $updateStmt = $db->prepare($updateQuery);
            $updateStmt->bindParam(':password', $hashedPassword);
            $updateStmt->bindParam(':user_id', $user['UserID']);
            
            if ($updateStmt->execute()) {
                $updated++;
                echo "✅ Usuario {$user['username']} actualizado\n";
                
                Logger::info("Password hashed for user", [
                    'username' => $user['username'],
                    'user_id' => $user['UserID']
                ]);
            } else {
                $errors++;
                echo "❌ Error actualizando usuario {$user['username']}\n";
            }
            
        } catch (Exception $e) {
            $errors++;
            echo "❌ Error procesando usuario {$user['username']}: " . $e->getMessage() . "\n";
            
            Logger::error("Password update failed", [
                'username' => $user['username'],
                'error' => $e->getMessage()
            ]);
        }
    }
    
    echo "\n📈 Resumen:\n";
    echo "✅ Usuarios actualizados: {$updated}\n";
    echo "❌ Errores: {$errors}\n";
    
    if ($errors === 0) {
        echo "\n🎉 ¡Actualización completada exitosamente!\n";
        echo "🔒 Todas las contraseñas ahora están protegidas con hash\n";
    } else {
        echo "\n⚠️  Actualización completada con errores\n";
        echo "🔍 Revisa los logs para más detalles\n";
    }
    
} catch (Exception $e) {
    echo "💥 Error fatal: " . $e->getMessage() . "\n";
    Logger::critical("Password update script failed", [
        'error' => $e->getMessage()
    ]);
    exit(1);
}
