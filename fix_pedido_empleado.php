<?php
// Script para arreglar la tabla pedido y permitir EmpleadoID NULL
require_once __DIR__ . '/config/Database.php';

try {
    $database = new Database();
    $db = $database->getConnection();
    
    echo "<h2>Arreglando tabla Pedido para permitir EmpleadoID NULL</h2>";
    
    // Paso 1: Verificar estructura actual
    echo "<h3>1. Estructura actual de la tabla pedido:</h3>";
    $stmt = $db->query("DESCRIBE pedido");
    echo "<table border='1'><tr><th>Campo</th><th>Tipo</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th></tr>";
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        echo "<tr>";
        echo "<td>" . $row['Field'] . "</td>";
        echo "<td>" . $row['Type'] . "</td>";
        echo "<td>" . $row['Null'] . "</td>";
        echo "<td>" . $row['Key'] . "</td>";
        echo "<td>" . $row['Default'] . "</td>";
        echo "<td>" . $row['Extra'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    // Paso 2: Deshabilitar verificación de foreign keys temporalmente
    echo "<h3>2. Deshabilitando verificación de foreign keys...</h3>";
    $db->exec("SET FOREIGN_KEY_CHECKS = 0");
    echo "✅ Verificación de foreign keys deshabilitada<br>";
    
    // Paso 3: Eliminar foreign key constraint si existe
    echo "<h3>3. Eliminando foreign key constraint...</h3>";
    try {
        $db->exec("ALTER TABLE `pedido` DROP FOREIGN KEY `pedido_ibfk_1`");
        echo "✅ Foreign key constraint eliminada<br>";
    } catch (PDOException $e) {
        echo "⚠️ Foreign key constraint no existía o ya fue eliminada: " . $e->getMessage() . "<br>";
    }
    
    // Paso 4: Modificar columna para permitir NULL
    echo "<h3>4. Modificando columna EmpleadoID para permitir NULL...</h3>";
    $db->exec("ALTER TABLE `pedido` MODIFY COLUMN `EmpleadoID` int(11) NULL");
    echo "✅ Columna EmpleadoID modificada para permitir NULL<br>";
    
    // Paso 5: Recrear foreign key constraint
    echo "<h3>5. Recreando foreign key constraint...</h3>";
    $db->exec("ALTER TABLE `pedido` ADD CONSTRAINT `pedido_ibfk_1` FOREIGN KEY (`EmpleadoID`) REFERENCES `empleado` (`EmpleadoID`) ON UPDATE CASCADE ON DELETE SET NULL");
    echo "✅ Foreign key constraint recreada<br>";
    
    // Paso 6: Rehabilitar verificación de foreign keys
    echo "<h3>6. Rehabilitando verificación de foreign keys...</h3>";
    $db->exec("SET FOREIGN_KEY_CHECKS = 1");
    echo "✅ Verificación de foreign keys rehabilitada<br>";
    
    // Paso 7: Verificar estructura final
    echo "<h3>7. Estructura final de la tabla pedido:</h3>";
    $stmt = $db->query("DESCRIBE pedido");
    echo "<table border='1'><tr><th>Campo</th><th>Tipo</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th></tr>";
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $nullStyle = ($row['Field'] === 'EmpleadoID' && $row['Null'] === 'YES') ? 'background-color: #d4edda;' : '';
        echo "<tr style='$nullStyle'>";
        echo "<td>" . $row['Field'] . "</td>";
        echo "<td>" . $row['Type'] . "</td>";
        echo "<td>" . $row['Null'] . "</td>";
        echo "<td>" . $row['Key'] . "</td>";
        echo "<td>" . $row['Default'] . "</td>";
        echo "<td>" . $row['Extra'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    echo "<h3>✅ ¡Migración completada exitosamente!</h3>";
    echo "<p>Ahora puedes crear pedidos sin empleado asociado.</p>";
    echo "<p><a href='pedidos.php'>Volver a Pedidos</a></p>";
    
} catch (PDOException $e) {
    echo "<h3>❌ Error durante la migración:</h3>";
    echo "<p style='color: red;'>" . $e->getMessage() . "</p>";
    echo "<p>Por favor, ejecuta el script SQL manualmente en phpMyAdmin.</p>";
}
?>
