<?php
session_start();

// Verificar si el usuario está autenticado
if (!isset($_SESSION['loggedin']) || !$_SESSION['loggedin']) {
    header('Location: login.php');
    exit();
}

require_once __DIR__ . '/config/Database.php';

$database = new Database();
$db = $database->getConnection();

echo "<h2>Usuarios Sin Empleado Asociado</h2>";

// Buscar usuarios que no tienen empleado asociado
$query = "SELECT u.*, s.Nombre as SucursalNombre 
          FROM users u 
          LEFT JOIN Empleado e ON u.UserID = e.UsuarioID 
          LEFT JOIN Sucursal s ON u.SucursalID = s.SucursalID
          WHERE e.UsuarioID IS NULL 
          AND u.rol IN ('gerente', 'empleado')";
$stmt = $db->prepare($query);
$stmt->execute();
$usuariosSinEmpleado = $stmt->fetchAll(PDO::FETCH_ASSOC);

if ($usuariosSinEmpleado) {
    echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
    echo "<tr style='background: #f8f9fa;'>";
    echo "<th>UserID</th><th>Username</th><th>Rol</th><th>Sucursal</th><th>Acción</th>";
    echo "</tr>";
    
    foreach ($usuariosSinEmpleado as $usuario) {
        echo "<tr>";
        echo "<td>" . $usuario['UserID'] . "</td>";
        echo "<td>" . $usuario['username'] . "</td>";
        echo "<td>" . $usuario['rol'] . "</td>";
        echo "<td>" . ($usuario['SucursalNombre'] ?? 'Sin sucursal') . "</td>";
        echo "<td>";
        echo "<a href='empleados.php?action=crear&usuario_id=" . $usuario['UserID'] . "' style='background: #28a745; color: white; padding: 5px 10px; text-decoration: none; border-radius: 3px;'>Crear Empleado</a>";
        echo "</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "<p style='color: green;'>✅ Todos los usuarios tienen empleado asociado.</p>";
}

echo "<br><a href='pedidos.php'>Volver a Pedidos</a> | <a href='empleados.php'>Ir a Empleados</a>";
?>
