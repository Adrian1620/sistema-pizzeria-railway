<?php
session_start();

// Verificar si el usuario está autenticado
if (!isset($_SESSION['loggedin']) || !$_SESSION['loggedin']) {
    echo "Usuario no autenticado";
    exit();
}

require_once __DIR__ . '/config/Database.php';

$database = new Database();
$db = $database->getConnection();

echo "<h2>Debug de Empleado</h2>";

// Información de la sesión
echo "<h3>Información de Sesión:</h3>";
echo "user_id: " . ($_SESSION['user_id'] ?? 'No definido') . "<br>";
echo "username: " . ($_SESSION['username'] ?? 'No definido') . "<br>";
echo "user_rol: " . ($_SESSION['user_rol'] ?? 'No definido') . "<br>";

// Verificar usuario en la base de datos
if (isset($_SESSION['user_id'])) {
    echo "<h3>Usuario en Base de Datos:</h3>";
    $stmt = $db->prepare("SELECT * FROM users WHERE UserID = :user_id");
    $stmt->bindParam(':user_id', $_SESSION['user_id']);
    $stmt->execute();
    $userData = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($userData) {
        echo "<pre>";
        print_r($userData);
        echo "</pre>";
    } else {
        echo "Usuario no encontrado en la base de datos<br>";
    }
    
    // Verificar empleado asociado
    echo "<h3>Empleado Asociado:</h3>";
    $stmt = $db->prepare("SELECT * FROM Empleado WHERE UsuarioID = :user_id");
    $stmt->bindParam(':user_id', $_SESSION['user_id']);
    $stmt->execute();
    $empleadoData = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($empleadoData) {
        echo "<pre>";
        print_r($empleadoData);
        echo "</pre>";
    } else {
        echo "No se encontró empleado asociado a este usuario<br>";
        
        // Mostrar todos los empleados para referencia
        echo "<h3>Todos los Empleados:</h3>";
        $stmt = $db->prepare("SELECT * FROM Empleado");
        $stmt->execute();
        $empleados = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        if ($empleados) {
            echo "<table border='1'>";
            echo "<tr><th>EmpleadoID</th><th>Nombre</th><th>Apellido</th><th>UsuarioID</th><th>SucursalID</th></tr>";
            foreach ($empleados as $emp) {
                echo "<tr>";
                echo "<td>" . $emp['EmpleadoID'] . "</td>";
                echo "<td>" . $emp['Nombre'] . "</td>";
                echo "<td>" . $emp['Apellido'] . "</td>";
                echo "<td>" . $emp['UsuarioID'] . "</td>";
                echo "<td>" . $emp['SucursalID'] . "</td>";
                echo "</tr>";
            }
            echo "</table>";
        }
    }
}

echo "<br><a href='pedidos.php'>Volver a Pedidos</a>";
?>
