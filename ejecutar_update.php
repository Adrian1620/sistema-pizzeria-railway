<?php
require_once 'config/database.php';

try {
    $db = new PDO($dsn, $username, $password, $options);
    
    echo "<h2>Ejecutando actualizaciones de base de datos...</h2>";
    
    // Agregar columna UsuarioID a Pedido
    echo "<p>1. Agregando columna UsuarioID a tabla Pedido...</p>";
    $sql1 = "ALTER TABLE Pedido ADD COLUMN IF NOT EXISTS UsuarioID INT NULL";
    $db->exec($sql1);
    echo "<p style='color: green;'>✅ Columna UsuarioID agregada</p>";
    
    // Agregar índice
    echo "<p>2. Agregando índice...</p>";
    $sql2 = "ALTER TABLE Pedido ADD INDEX IF NOT EXISTS idx_pedido_usuario (UsuarioID)";
    $db->exec($sql2);
    echo "<p style='color: green;'>✅ Índice agregado</p>";
    
    // Agregar foreign key
    echo "<p>3. Agregando foreign key...</p>";
    $sql3 = "ALTER TABLE Pedido ADD CONSTRAINT IF NOT EXISTS fk_pedido_usuario FOREIGN KEY (UsuarioID) REFERENCES users(UserID) ON UPDATE CASCADE ON DELETE SET NULL";
    $db->exec($sql3);
    echo "<p style='color: green;'>✅ Foreign key agregada</p>";
    
    // Agregar Nombre y Apellido a users
    echo "<p>4. Agregando columnas Nombre y Apellido a tabla users...</p>";
    $sql4 = "ALTER TABLE users ADD COLUMN IF NOT EXISTS Nombre VARCHAR(60) NULL, ADD COLUMN IF NOT EXISTS Apellido VARCHAR(60) NULL";
    $db->exec($sql4);
    echo "<p style='color: green;'>✅ Columnas Nombre y Apellido agregadas</p>";
    
    echo "<h3 style='color: green;'>✅ Todas las actualizaciones completadas exitosamente!</h3>";
    echo "<p><a href='pedidos.php?action=crear'>Ir a crear pedido</a></p>";
    
} catch (PDOException $e) {
    echo "<h3 style='color: red;'>❌ Error: " . $e->getMessage() . "</h3>";
}
?>
