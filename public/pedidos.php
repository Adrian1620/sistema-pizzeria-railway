<?php
session_start();

// Verificar si el usuario está autenticado
if (!isset($_SESSION['loggedin']) || !$_SESSION['loggedin']) {
    header('Location: login.php');
    exit();
}

// Incluir archivos necesarios
require_once __DIR__ . '/../src/Model/Pedido.php'; // Ruta corregida
require_once __DIR__ . '/../src/Service/PedidoService.php'; // Ruta corregida
require_once __DIR__ . '/../src/Service/DetallePedidoService.php'; // Servicio de detalles
require_once __DIR__ . '/../src/Service/EmpleadoService.php'; // Servicio de empleados
require_once __DIR__ . '/../src/Service/MenuService.php'; // Servicio de menús
require_once __DIR__ . '/../src/Service/SucursalService.php'; // Servicio de sucursales
require_once __DIR__ . '/../config/Database.php'; // Ruta corregida

// Inicializar conexión a la base de datos y servicios
$database = new Database();
$db = $database->getConnection();
$pedidoService = new PedidoService($db);
$detallePedidoService = new DetallePedidoService($db);
$empleadoService = new EmpleadoService($db);
$menuService = new MenuService($db);
$sucursalService = new SucursalService($db);

// Determinar la acción
$action = isset($_GET['action']) ? $_GET['action'] : 'listar';

// Manejar acciones de formulario
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $empleadoID = isset($_POST['empleado_id']) ? $_POST['empleado_id'] : '';
    $sucursalID = isset($_POST['sucursal_id']) ? $_POST['sucursal_id'] : 0;
    $id = isset($_POST['id']) ? $_POST['id'] : 0;
    $detalles = isset($_POST['detalles']) ? $_POST['detalles'] : []; // Detalles del pedido
    $fechaPedido = date('Y-m-d H:i:s'); // Fecha actual

    // Validar que la sucursal y empleado sean correctos del usuario (excepto para admin)
    $userRole = isset($_SESSION['user_rol']) ? $_SESSION['user_rol'] : '';
    if ($userRole !== 'admin') {
        // Obtener la información del usuario logueado
        $stmt = $db->prepare("SELECT SucursalID FROM users WHERE UserID = :user_id");
        $stmt->bindParam(':user_id', $_SESSION['user_id']);
        $stmt->execute();
        $userData = $stmt->fetch(PDO::FETCH_ASSOC);
        
        // Validar sucursal
        if ($userData && $userData['SucursalID'] != $sucursalID) {
            echo "<div style='background:#f8d7da;color:#721c24;padding:10px;border-radius:6px;'>Error: No tiene permisos para crear pedidos en esta sucursal.</div>";
            exit();
        }
        
        // Validar que el empleado pertenezca al usuario logueado (si hay empleado asociado)
        if (!empty($empleadoID)) {
            $stmtEmpleado = $db->prepare("SELECT EmpleadoID FROM Empleado WHERE UsuarioID = :user_id");
            $stmtEmpleado->bindParam(':user_id', $_SESSION['user_id']);
            $stmtEmpleado->execute();
            $empleadoData = $stmtEmpleado->fetch(PDO::FETCH_ASSOC);
            if ($empleadoData && $empleadoData['EmpleadoID'] != $empleadoID) {
                echo "<div style='background:#f8d7da;color:#721c24;padding:10px;border-radius:6px;'>Error: No tiene permisos para crear pedidos con este empleado.</div>";
                exit();
            }
        }
        // Si no hay empleadoID, se permitirá crear el pedido usando el usuario directamente (como en inventario)
    }

    if ($action === 'crear') {
        // Validar que haya sucursal asignada (como en inventario)
        if (empty($sucursalID)) {
            echo "<div style='background:#f8d7da;color:#721c24;padding:10px;border-radius:6px;'>No tiene una sucursal asignada. Asigne una sucursal al usuario para poder crear pedidos.</div>";
        } else {
            // Validar stock según recetas y sucursal
            $faltantes = $pedidoService->validarStockParaDetalles($detalles, $sucursalID);
            if (!empty($faltantes)) {
                $mensajeError = "No se puede crear el pedido por los siguientes problemas:<br>";
                foreach ($faltantes as $falta) {
                    if (isset($falta['error']) && $falta['error'] === 'inventario_sucursal_diferente') {
                        $mensajeError .= "• El ingrediente ID {$falta['InventarioID']} no está disponible en su sucursal (Sucursal del inventario: {$falta['sucursal_inventario']}, Sucursal del pedido: {$falta['sucursal_pedido']})<br>";
                    } else {
                        $mensajeError .= "• No hay inventario suficiente para el ingrediente ID {$falta['InventarioID']} (requerido: {$falta['requerido']}, disponible: {$falta['stock']})<br>";
                    }
                }
                echo "<div style='background:#f8d7da;color:#721c24;padding:10px;border-radius:6px;'>$mensajeError</div>";
            } else {
                // Pasar UsuarioID de la sesión para guardar quién creó el pedido
                $usuarioID = null;
                if (!empty($_SESSION['user_id'])) {
                    $usuarioID = $_SESSION['user_id'];
                } elseif (!empty($_SESSION['UserID'])) {
                    $usuarioID = $_SESSION['UserID'];
                } elseif (!empty($_SESSION['username'])) {
                    // Si no hay ID, buscar por username
                    $stmt = $db->prepare("SELECT UserID FROM users WHERE username = ?");
                    $stmt->execute([$_SESSION['username']]);
                    $usuario = $stmt->fetch(PDO::FETCH_ASSOC);
                    if ($usuario) {
                        $usuarioID = $usuario['UserID'];
                    }
                }
                $pedidoID = $pedidoService->crearPedido($fechaPedido, $empleadoID, $sucursalID, $usuarioID);
        if ($pedidoID) {
            foreach ($detalles as $detalle) {
                if (!empty($detalle['menu_id']) && !empty($detalle['cantidad']) && !empty($detalle['precio_unitario'])) {
                    $detallePedidoService->crearDetalle($pedidoID, $detalle['menu_id'], $detalle['cantidad'], $detalle['precio_unitario']);
                        }
                    }
                    // Aplicar salidas de inventario vinculando PedidoID
                    $pedidoService->aplicarSalidaInventarioPorDetalles($detalles, $pedidoID);
                    header('Location: pedidos.php');
                    exit();
                } else {
                    echo "<div style='background:#f8d7da;color:#721c24;padding:10px;border-radius:6px;'>No se pudo crear el pedido.</div>";
                }
            }
        }
    } elseif ($action === 'editar') {
        // Validar que el pedido pertenezca a la sucursal del usuario (excepto para admin)
        if ($userRole !== 'admin') {
            $pedidoOriginal = $pedidoService->obtenerPedidoPorId($id);
            if ($pedidoOriginal && $pedidoOriginal['SucursalID'] != $sucursalID) {
                echo "<div style='background:#f8d7da;color:#721c24;padding:10px;border-radius:6px;'>Error: No tiene permisos para editar pedidos de esta sucursal.</div>";
                exit();
            }
        }
        
        $result = $pedidoService->actualizarPedido($id, $fechaPedido, $empleadoID, $sucursalID);
        if ($result) {
            // Eliminar detalles existentes
            $pedidoService->eliminarDetallesPedido($id);
            // Crear nuevos detalles
            $faltantes = $pedidoService->validarStockParaDetalles($detalles);
            if (!empty($faltantes)) {
                echo "<div style='background:#f8d7da;color:#721c24;padding:10px;border-radius:6px;'>No hay inventario suficiente para algunos ingredientes. Verifique existencias.</div>";
            } else {
            foreach ($detalles as $detalle) {
                if (!empty($detalle['menu_id']) && !empty($detalle['cantidad']) && !empty($detalle['precio_unitario'])) {
                    $detallePedidoService->crearDetalle($id, $detalle['menu_id'], $detalle['cantidad'], $detalle['precio_unitario']);
                }
            }
                $pedidoService->aplicarSalidaInventarioPorDetalles($detalles, $id);
                header('Location: pedidos.php');
                exit();
            }
        } else {
            echo "<div style='background:#f8d7da;color:#721c24;padding:10px;border-radius:6px;'>No se pudo actualizar el pedido.</div>";
        }
    }
}

// Manejar eliminación
if ($action === 'eliminar') {
    $id = isset($_GET['id']) ? $_GET['id'] : 0;
    
    // Validar que el pedido pertenezca a la sucursal del usuario (excepto para admin)
    $userRole = isset($_SESSION['user_rol']) ? $_SESSION['user_rol'] : '';
    if ($userRole !== 'admin') {
        $pedidoAEliminar = $pedidoService->obtenerPedidoPorId($id);
        if ($pedidoAEliminar) {
            // Obtener la sucursal del usuario logueado
            $stmt = $db->prepare("SELECT SucursalID FROM users WHERE UserID = :user_id");
            $stmt->bindParam(':user_id', $_SESSION['user_id']);
            $stmt->execute();
            $userData = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($userData && $userData['SucursalID'] != $pedidoAEliminar['SucursalID']) {
                echo "<div style='background:#f8d7da;color:#721c24;padding:10px;border-radius:6px;'>Error: No tiene permisos para eliminar pedidos de esta sucursal.</div>";
                exit();
            }
        }
    }
    
    $pedidoService->eliminarPedido($id);
    header('Location: pedidos.php');
    exit();
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pizza4elements - Gestión de Pedidos</title>
    <link rel="stylesheet" href="style.css">
    <link rel="icon" href="images/logos/logo4.png" type="image/x-icon">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="css/pizza-spinner.css">
    <style>
        body {
            font-family: Arial, sans-serif;
            background: url('images/backgrounds/Gemini_Generated_Image_61i65r61i65r61i6.png') no-repeat center center fixed;
            background-size: cover;
            color: #333;
            margin: 0;
            padding: 0;
        }
        .navbar a {
            color: white;
            text-decoration: none;
            padding: 10px 15px;
            display: inline-block;
        }
        .navbar a:hover {
            background-color: #575757;
            border-radius: 5px;
        }
        
        .nav-left {
            display: flex;
            align-items: center;
        }
        
        .nav-right {
            display: flex;
            align-items: center;
        }
        
        .user-profile {
            display: flex;
            align-items: center;
            gap: 15px;
            background: rgba(255, 255, 255, 0.1);
            padding: 8px 15px;
            border-radius: 25px;
            backdrop-filter: blur(10px);
        }
        
        .user-name {
            color: white;
            font-weight: 600;
            font-size: 14px;
        }
        
        .profile-link, .logout-link {
            color: white;
            text-decoration: none;
            padding: 12px;
            border-radius: 50%;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            width: 45px;
            height: 45px;
            font-size: 18px;
        }
        
        .profile-link:hover, .logout-link:hover {
            background-color: rgba(255, 255, 255, 0.2);
            transform: scale(1.1);
        }
        .container {
            width: 80%;
            margin: 0 auto;
            padding: 20px;
            background: rgba(255, 255, 255, 0.8);
            border-radius: 10px;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
        }
        h1 {
            text-align: center;
            color: #333;
        }
        .form-group {
            margin-bottom: 15px;
        }
        .form-group label {
            display: block;
            margin-bottom: 5px;
        }
        .form-group input, .form-group select {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
        }
        .detalle-item {
            border: 1px solid #ddd;
            padding: 15px;
            margin-bottom: 15px;
            border-radius: 5px;
            background-color: #f9f9f9;
        }
        .total-section {
            background-color: #e9ecef;
            padding: 15px;
            border-radius: 5px;
            margin-top: 20px;
            text-align: center;
        }
        .total-amount {
            font-size: 1.5em;
            font-weight: bold;
            color: #28a745;
        }
        .readonly-field {
            background-color: #e9ecef;
            cursor: not-allowed;
        }
        .form-group button {
            background-color: #28a745;
            color: white;
            border: none;
            padding: 10px 15px;
            border-radius: 5px;
            cursor: pointer;
        }
        .form-group button:hover {
            background-color: #218838;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        table, th, td {
            border: 1px solid #ddd;
        }
        th, td {
            padding: 10px;
            text-align: left;
        }
        th {
            background-color: #f4f4f4;
        }
        .actions a {
            color: #007bff;
            text-decoration: none;
            margin-right: 10px;
        }
        .actions a:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <?php include 'includes/navbar_styles.php'; ?>
    <?php include 'includes/navbar.php'; ?>

    <div class="container">
        <?php if ($action === 'listar'): ?>
            <h1>Lista de Pedidos</h1>
            <a href="pedidos.php?action=crear" class="form-group"><button><i class="fas fa-plus"></i> Agregar Nuevo Pedido</button></a>
            <?php
            // Determinar sucursal según rol del usuario
            $sucursalUsuario = PermissionMiddleware::obtenerSucursalUsuario($db);
            
            $pedidos = $pedidoService->obtenerTodosLosPedidos($sucursalUsuario);
            if ($pedidos && $pedidos->rowCount() > 0):
            ?>
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Fecha de Pedido</th>
                            <th>Empleado</th>
                            <th>Sucursal</th>
                            <th>Total</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($row = $pedidos->fetch(PDO::FETCH_ASSOC)): ?>
                            <?php 
                            // Obtener información del empleado o usuario
                            $nombreEmpleado = '';
                            if (!empty($row['EmpleadoID'])) {
                            $empleado = $empleadoService->obtenerEmpleadoPorId($row['EmpleadoID']);
                                $nombreEmpleado = $empleado ? ($empleado['Nombre'] . ' ' . $empleado['Apellido']) : '';
                            }
                            if (empty($nombreEmpleado)) {
                                // Si no hay empleado asociado o no se encontró, usar Nombre y Apellido del usuario
                                if (!empty($row['UsuarioID'])) {
                                    try {
                                        $stmtU = $db->prepare("SELECT UserID, username, Nombre, Apellido FROM users WHERE UserID = ?");
                                        $stmtU->execute([$row['UsuarioID']]);
                                        $u = $stmtU->fetch(PDO::FETCH_ASSOC);
                                        if ($u) {
                                            $nombre = trim($u['Nombre'] ?? '');
                                            $apellido = trim($u['Apellido'] ?? '');
                                            $nombreUsuario = trim($nombre . ' ' . $apellido);
                                            if (!empty($nombreUsuario)) {
                                                $nombreEmpleado = $nombreUsuario;
                                            } else {
                                                $nombreEmpleado = 'Usuario sin nombre (username: ' . ($u['username'] ?? 'N/A') . ')';
                                            }
                                        } else {
                                            $nombreEmpleado = 'Usuario no encontrado (ID: ' . $row['UsuarioID'] . ')';
                                        }
                                    } catch (Exception $e) {
                                        $nombreEmpleado = 'Error al obtener usuario';
                                    }
                                } else {
                                    $nombreEmpleado = 'Usuario no asignado';
                                }
                            }
                            
                            // Obtener información de la sucursal
                            $sucursal = $sucursalService->obtenerSucursalPorId($row['SucursalID']);
                            $nombreSucursal = $sucursal ? $sucursal['Nombre'] : 'Sucursal no encontrada';
                            
                            // Calcular total del pedido
                            $detallesPedido = $pedidoService->obtenerDetallesPedido($row['PedidoID']);
                            $total = 0;
                            if ($detallesPedido) {
                                foreach ($detallesPedido as $detalle) {
                                    $total += $detalle['Cantidad'] * $detalle['PrecioUnitario'];
                                }
                            }
                            ?>
                            <tr>
                                <td><?php echo htmlspecialchars($row['PedidoID']); ?></td>
                                <td><?php echo htmlspecialchars($row['FechaPedido']); ?></td>
                                <td><?php echo htmlspecialchars($nombreEmpleado); ?></td>
                                <td><?php echo htmlspecialchars($nombreSucursal); ?></td>
                                <td>Q<?php echo number_format($total, 2); ?></td>
                                <td class="actions">
                                    <a href="pedidos.php?action=editar&id=<?php echo htmlspecialchars($row['PedidoID']); ?>"><i class="fas fa-edit"></i> Editar</a>
                                    <a href="facturas.php?action=crear&pedido_id=<?php echo htmlspecialchars($row['PedidoID']); ?>" style="color: #28a745;"><i class="fas fa-file-invoice-dollar"></i> Facturar</a>
                                    <a href="pedidos.php?action=eliminar&id=<?php echo htmlspecialchars($row['PedidoID']); ?>" onclick="return confirm('¿Estás seguro de que deseas eliminar este pedido?');"><i class="fas fa-trash"></i> Eliminar</a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p>No se encontraron pedidos.</p>
            <?php endif; ?>

        <?php elseif ($action === 'crear' || $action === 'editar'): ?>
            <h1><?php echo ($action === 'crear') ? 'Agregar Nuevo Pedido' : 'Editar Pedido'; ?></h1>
            
            <?php
            // Obtener información del usuario logueado
            $nombreUsuario = 'Usuario no encontrado';
            
            // Intentar obtener el ID del usuario de diferentes formas
            $userId = null;
            if (!empty($_SESSION['user_id'])) {
                $userId = $_SESSION['user_id'];
            } elseif (!empty($_SESSION['UserID'])) {
                $userId = $_SESSION['UserID'];
            } elseif (!empty($_SESSION['username'])) {
                // Si no hay ID, buscar por username
                try {
                    $stmt = $db->prepare("SELECT UserID, username, Nombre, Apellido FROM users WHERE username = ?");
                    $stmt->execute([$_SESSION['username']]);
                    $usuario = $stmt->fetch(PDO::FETCH_ASSOC);
                    if ($usuario) {
                        $nombre = $usuario['Nombre'] ?? '';
                        $apellido = $usuario['Apellido'] ?? '';
                        $nombreUsuario = trim($nombre . ' ' . $apellido);
                        if (empty($nombreUsuario)) {
                            $nombreUsuario = 'Usuario sin nombre (username: ' . ($usuario['username'] ?? 'N/A') . ')';
                        }
                    } else {
                        $nombreUsuario = 'Usuario no existe en BD (username: ' . $_SESSION['username'] . ')';
                    }
                } catch (Exception $e) {
                    $nombreUsuario = 'Error en consulta por username: ' . $e->getMessage();
                }
            }
            
            // Si tenemos userId, buscar por ID
            if ($userId && $nombreUsuario === 'Usuario no encontrado') {
                try {
                    $stmt = $db->prepare("SELECT UserID, username, Nombre, Apellido FROM users WHERE UserID = ?");
                    $stmt->execute([$userId]);
                    $usuario = $stmt->fetch(PDO::FETCH_ASSOC);
                    if ($usuario) {
                        $nombre = $usuario['Nombre'] ?? '';
                        $apellido = $usuario['Apellido'] ?? '';
                        $nombreUsuario = trim($nombre . ' ' . $apellido);
                        if (empty($nombreUsuario)) {
                            $nombreUsuario = 'Usuario sin nombre (username: ' . ($usuario['username'] ?? 'N/A') . ')';
                        }
            } else {
                        $nombreUsuario = 'Usuario no existe en BD (ID: ' . $userId . ')';
                    }
                } catch (Exception $e) {
                    $nombreUsuario = 'Error en consulta por ID: ' . $e->getMessage();
                }
            }
            
            // Si aún no encontramos nada
            if ($nombreUsuario === 'Usuario no encontrado') {
                $sessionVars = array_keys($_SESSION);
                $nombreUsuario = 'No se pudo obtener usuario. Variables: ' . implode(', ', $sessionVars);
            }
            
            // Obtener todos los menús disponibles
            $menus = $menuService->obtenerTodosLosMenus();
            ?>
            
            <div class="form-group">
                <label>Usuario:</label>
                <input type="text" value="<?php echo htmlspecialchars($nombreUsuario); ?>" class="readonly-field" readonly>
                <small style="color: #6c757d; display: block; margin-top: 5px;">
                    ℹ️ Usuario logueado
                </small>
                <!-- DEBUG: user_id=<?php echo $_SESSION['user_id'] ?? 'NULL'; ?>, nombreUsuario='<?php echo $nombreUsuario; ?>' -->
            </div>
            
            <form action="pedidos.php?action=<?php echo htmlspecialchars($action); ?>" method="POST" id="pedidoForm">
                <?php if ($action === 'editar'): ?>
                    <?php
                    $id = isset($_GET['id']) ? $_GET['id'] : 0;
                    $pedido = $pedidoService->obtenerPedidoPorId($id);

                    if (is_array($pedido) && isset($pedido['PedidoID'])):
                        // Validar que el pedido pertenezca a la sucursal del usuario (excepto para admin)
                        $userRole = isset($_SESSION['user_rol']) ? $_SESSION['user_rol'] : '';
                        $puedeEditar = true;
                        if ($userRole !== 'admin') {
                            $stmt = $db->prepare("SELECT SucursalID FROM users WHERE UserID = :user_id");
                            $stmt->bindParam(':user_id', $_SESSION['user_id']);
                            $stmt->execute();
                            $userData = $stmt->fetch(PDO::FETCH_ASSOC);
                            if ($userData && $userData['SucursalID'] != $pedido['SucursalID']) {
                                $puedeEditar = false;
                            }
                        }
                        
                        if ($puedeEditar):
                    ?>
                        <input type="hidden" name="id" value="<?php echo htmlspecialchars($pedido['PedidoID']); ?>">
                    <?php else: ?>
                        <p style="color: red;">No tiene permisos para editar este pedido.</p>
                    <?php endif; ?>
                    <?php else: ?>
                        <p>Pedido no encontrado.</p>
                    <?php endif; ?>
                <?php endif; ?>
                

                <div class="form-group">
                    <label for="sucursal_id_display">Sucursal:</label>
                    <select id="sucursal_id_display" disabled>
                        <option value="">Seleccione una sucursal</option>
                        <?php 
                        $sucursalesForm = $sucursalService->obtenerTodasLasSucursales();
                        
                        // Determinar la sucursal asignada (igual que en inventario)
                        $sucursalValor = null;
                        $sucursalNombre = null;
                        
                        if ($action === 'editar' && isset($pedido['SucursalID'])) {
                            $sucursalValor = $pedido['SucursalID'];
                        } elseif ($empleadoLogueado && isset($empleadoLogueado['SucursalID'])) {
                            $sucursalValor = $empleadoLogueado['SucursalID'];
                        } elseif ($usuarioLogueado && isset($usuarioLogueado['SucursalID'])) {
                            $sucursalValor = $usuarioLogueado['SucursalID'];
                        } else {
                            // Fallback: obtener sucursal directamente de la base de datos (igual que en inventario)
                            $usrStmt = $db->prepare("SELECT SucursalID FROM users WHERE username = :u OR UserID = :uid LIMIT 1");
                            $usrStmt->bindParam(':u', $_SESSION['username']);
                            $usrStmt->bindParam(':uid', $_SESSION['user_id']);
                            $usrStmt->execute();
                            $usrRow = $usrStmt->fetch(PDO::FETCH_ASSOC);
                            $sucursalValor = $usrRow ? $usrRow['SucursalID'] : null;
                        }
                        
                        // Obtener el nombre de la sucursal
                        if ($sucursalValor) {
                            $stmtSucNombre = $db->prepare("SELECT Nombre FROM Sucursal WHERE SucursalID = :sucursal_id");
                            $stmtSucNombre->bindParam(':sucursal_id', $sucursalValor);
                            $stmtSucNombre->execute();
                            $sucNombreData = $stmtSucNombre->fetch(PDO::FETCH_ASSOC);
                            if ($sucNombreData) {
                                $sucursalNombre = $sucNombreData['Nombre'];
                            }
                        }
                        if ($sucursalesForm && $sucursalesForm->rowCount() > 0): 
                            while ($sucursal = $sucursalesForm->fetch(PDO::FETCH_ASSOC)): ?>
                                <option value="<?php echo htmlspecialchars($sucursal['SucursalID']); ?>" 
                                    <?php echo ($sucursalValor && $sucursalValor == $sucursal['SucursalID']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($sucursal['Nombre']); ?>
                                </option>
                            <?php endwhile; 
                        endif; ?>
                    </select>
                    <input type="hidden" id="sucursal_id" name="sucursal_id" value="<?php echo htmlspecialchars($sucursalValor ?? ''); ?>" required>
                    <?php if ($sucursalNombre): ?>
                        <small style="color: #28a745; display: block; margin-top: 5px;">
                            ✅ Sucursal: <?php echo htmlspecialchars($sucursalNombre); ?>
                        </small>
                    <?php else: ?>
                        <small style="color: #dc3545; display: block; margin-top: 5px;">
                            ⚠️ No se pudo determinar la sucursal asignada
                        </small>
                    <?php endif; ?>
                </div>

                <div id="detalles">
                    <h2>Detalles del Pedido</h2>
                    <div id="detalles-container">
                        <?php if ($action === 'editar' && isset($pedido['PedidoID'])): ?>
                            <?php
                            $detallesPedido = $pedidoService->obtenerDetallesPedido($pedido['PedidoID']);
                            if ($detallesPedido):
                                $detalleIndex = 0;
                                foreach ($detallesPedido as $detalle):
                            ?>
                                <div class="detalle-item" data-index="<?php echo $detalleIndex; ?>">
                                    <h4>Producto <?php echo $detalleIndex + 1; ?></h4>
                                    
                                    <div class="form-group">
                                        <label>Menú:</label>
                                        <select name="detalles[<?php echo $detalleIndex; ?>][menu_id]" class="menu-select" data-index="<?php echo $detalleIndex; ?>" required>
                                            <option value="">Seleccione un menú</option>
                                            <?php 
                                            $menusEdit = $menuService->obtenerTodosLosMenus();
                                            if ($menusEdit && $menusEdit->rowCount() > 0): 
                                                while ($menu = $menusEdit->fetch(PDO::FETCH_ASSOC)): ?>
                                                    <option value="<?php echo htmlspecialchars($menu['MenuID']); ?>" 
                                                            data-precio="<?php echo htmlspecialchars($menu['Precio']); ?>"
                                                            <?php echo ($detalle['MenuID'] == $menu['MenuID']) ? 'selected' : ''; ?>>
                                                        <?php echo htmlspecialchars($menu['Nombre']); ?> - Q<?php echo number_format($menu['Precio'], 2); ?>
                                                    </option>
                                                <?php endwhile; 
                                            endif; ?>
                                        </select>
                                    </div>

                                    <div class="form-group">
                                        <label>Cantidad:</label>
                                        <input type="number" name="detalles[<?php echo $detalleIndex; ?>][cantidad]" 
                                               class="cantidad-input" data-index="<?php echo $detalleIndex; ?>" 
                                               value="<?php echo htmlspecialchars($detalle['Cantidad']); ?>" 
                                               min="1" required>
                                    </div>

                                    <div class="form-group">
                                        <label>Precio Unitario:</label>
                                        <input type="number" step="0.01" name="detalles[<?php echo $detalleIndex; ?>][precio_unitario]" 
                                               class="precio-input readonly-field" data-index="<?php echo $detalleIndex; ?>" 
                                               value="<?php echo htmlspecialchars($detalle['PrecioUnitario']); ?>" readonly>
                                    </div>

                                    <div class="form-group">
                                        <label>Subtotal:</label>
                                        <input type="text" class="subtotal-display readonly-field" data-index="<?php echo $detalleIndex; ?>" 
                                               value="Q<?php echo number_format($detalle['Cantidad'] * $detalle['PrecioUnitario'], 2); ?>" readonly>
                                    </div>
                                    
                                    <button type="button" class="btn-remove-detalle" onclick="removeDetalle(<?php echo $detalleIndex; ?>)">Eliminar Producto</button>
                                </div>
                            <?php 
                                $detalleIndex++;
                                endforeach; 
                            endif; ?>
                        <?php else: ?>
                            <div class="detalle-item" data-index="0">
                                <h4>Producto 1</h4>
                                
                                <div class="form-group">
                                    <label>Menú:</label>
                                    <select name="detalles[0][menu_id]" class="menu-select" data-index="0" required>
                                        <option value="">Seleccione un menú</option>
                                        <?php if ($menus && $menus->rowCount() > 0): 
                                            while ($menu = $menus->fetch(PDO::FETCH_ASSOC)): ?>
                                                <option value="<?php echo htmlspecialchars($menu['MenuID']); ?>" 
                                                        data-precio="<?php echo htmlspecialchars($menu['Precio']); ?>">
                                                    <?php echo htmlspecialchars($menu['Nombre']); ?> - Q<?php echo number_format($menu['Precio'], 2); ?>
                                                </option>
                                            <?php endwhile; 
                                        endif; ?>
                                    </select>
                                </div>

                                <div class="form-group">
                                    <label>Cantidad:</label>
                                    <input type="number" name="detalles[0][cantidad]" class="cantidad-input" 
                                           data-index="0" value="1" min="1" required>
                                </div>

                                <div class="form-group">
                                    <label>Precio Unitario:</label>
                                    <input type="number" step="0.01" name="detalles[0][precio_unitario]" 
                                           class="precio-input readonly-field" data-index="0" readonly>
                                </div>

                                <div class="form-group">
                                    <label>Subtotal:</label>
                                    <input type="text" class="subtotal-display readonly-field" data-index="0" 
                                           value="Q0.00" readonly>
                                </div>
                                
                                <button type="button" class="btn-remove-detalle" onclick="removeDetalle(0)">Eliminar Producto</button>
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <button type="button" onclick="addDetalle()">Agregar Otro Producto</button>
                </div>

                <div class="total-section">
                    <h3>Total del Pedido</h3>
                    <div class="total-amount" id="total-pedido">Q0.00</div>
                </div>

                <div class="form-group">
                    <button type="submit">Guardar Pedido</button>
                </div>
            </form>
            
            <script>
                let detalleCount = <?php echo ($action === 'editar' && isset($detalleIndex)) ? $detalleIndex : 1; ?>;
                
                // Datos de menús para JavaScript
                const menusData = [
                    <?php 
                    $menusJS = $menuService->obtenerTodosLosMenus();
                    if ($menusJS && $menusJS->rowCount() > 0): 
                        $menuArray = [];
                        while ($menu = $menusJS->fetch(PDO::FETCH_ASSOC)): 
                            $menuArray[] = "{id: " . $menu['MenuID'] . ", nombre: '" . addslashes($menu['Nombre']) . "', precio: " . $menu['Precio'] . "}";
                        endwhile;
                        echo implode(', ', $menuArray);
                    endif; ?>
                ];
                
                function updatePrecio(index) {
                    const menuSelect = document.querySelector(`select[data-index="${index}"]`);
                    const precioInput = document.querySelector(`input.precio-input[data-index="${index}"]`);
                    
                    if (menuSelect.value) {
                        const selectedOption = menuSelect.options[menuSelect.selectedIndex];
                        const precio = selectedOption.getAttribute('data-precio');
                        precioInput.value = precio;
                        updateSubtotal(index);
                    } else {
                        precioInput.value = '';
                        updateSubtotal(index);
                    }
                }
                
                function updateSubtotal(index) {
                    const cantidadInput = document.querySelector(`input.cantidad-input[data-index="${index}"]`);
                    const precioInput = document.querySelector(`input.precio-input[data-index="${index}"]`);
                    const subtotalDisplay = document.querySelector(`input.subtotal-display[data-index="${index}"]`);
                    
                    const cantidad = parseFloat(cantidadInput.value) || 0;
                    const precio = parseFloat(precioInput.value) || 0;
                    const subtotal = cantidad * precio;
                    
                    subtotalDisplay.value = 'Q' + subtotal.toFixed(2);
                    updateTotal();
                }
                
                function updateTotal() {
                    let total = 0;
                    document.querySelectorAll('.subtotal-display').forEach(function(subtotalDisplay) {
                        const value = subtotalDisplay.value.replace('Q', '');
                        total += parseFloat(value) || 0;
                    });
                    
                    document.getElementById('total-pedido').textContent = 'Q' + total.toFixed(2);
                }
                
                function addDetalle() {
                    const container = document.getElementById('detalles-container');
                    const newDetalle = document.createElement('div');
                    newDetalle.className = 'detalle-item';
                    newDetalle.setAttribute('data-index', detalleCount);
                    
                    newDetalle.innerHTML = `
                        <h4>Producto ${detalleCount + 1}</h4>
                        
                        <div class="form-group">
                            <label>Menú:</label>
                            <select name="detalles[${detalleCount}][menu_id]" class="menu-select" data-index="${detalleCount}" required>
                                <option value="">Seleccione un menú</option>
                                ${menusData.map(menu => `<option value="${menu.id}" data-precio="${menu.precio}">${menu.nombre} - Q${menu.precio.toFixed(2)}</option>`).join('')}
                            </select>
                        </div>

                        <div class="form-group">
                            <label>Cantidad:</label>
                            <input type="number" name="detalles[${detalleCount}][cantidad]" class="cantidad-input" 
                                   data-index="${detalleCount}" value="1" min="1" required>
                        </div>

                        <div class="form-group">
                            <label>Precio Unitario:</label>
                            <input type="number" step="0.01" name="detalles[${detalleCount}][precio_unitario]" 
                                   class="precio-input readonly-field" data-index="${detalleCount}" readonly>
                        </div>

                        <div class="form-group">
                            <label>Subtotal:</label>
                            <input type="text" class="subtotal-display readonly-field" data-index="${detalleCount}" 
                                   value="Q0.00" readonly>
                        </div>
                        
                        <button type="button" class="btn-remove-detalle" onclick="removeDetalle(${detalleCount})">Eliminar Producto</button>
                    `;
                    
                    container.appendChild(newDetalle);
                    attachEventListeners(detalleCount);
                    detalleCount++;
                }
                
                function removeDetalle(index) {
                    const detalle = document.querySelector(`div[data-index="${index}"]`);
                    if (detalle) {
                        detalle.remove();
                        updateTotal();
                        
                        // Renumerar los productos
                        const detalles = document.querySelectorAll('.detalle-item');
                        detalles.forEach((detalle, i) => {
                            detalle.querySelector('h4').textContent = `Producto ${i + 1}`;
                        });
                    }
                }
                
                function attachEventListeners(index) {
                    const menuSelect = document.querySelector(`select[data-index="${index}"]`);
                    const cantidadInput = document.querySelector(`input.cantidad-input[data-index="${index}"]`);
                    
                    if (menuSelect) {
                        menuSelect.addEventListener('change', function() {
                            updatePrecio(index);
                        });
                    }
                    
                    if (cantidadInput) {
                        cantidadInput.addEventListener('input', function() {
                            updateSubtotal(index);
                        });
                    }
                }
                
                // Inicializar event listeners para elementos existentes
                document.addEventListener('DOMContentLoaded', function() {
                    document.querySelectorAll('.menu-select').forEach(function(select) {
                        const index = select.getAttribute('data-index');
                        attachEventListeners(index);
                        
                        // Si ya hay un valor seleccionado (modo edición), actualizar precio
                        if (select.value) {
                            updatePrecio(index);
                        }
                    });
                    
                    // Calcular total inicial
                    updateTotal();
                });
            </script>
        <?php endif; ?>
    </div>
    
    <!-- Pizza Spinner JavaScript -->
    <script src="js/pizza-spinner.js"></script>
    
    <!-- Implementación del spinner en pedidos -->
    <script>
        // Función para mostrar spinner al procesar pedidos
        function procesarPedido(formId) {
            showFormSpinner(formId, '🍕 Procesando pedido...');
            
            // Simular procesamiento (esto se ejecutará antes de enviar el formulario)
            setTimeout(() => {
                hideFormSpinner(formId);
                // Aquí se enviaría el formulario
                document.getElementById(formId).submit();
            }, 2000);
        }
        
        // Función para mostrar spinner en botones de acción
        function procesarAccion(buttonId, accion) {
            showButtonSpinner(buttonId, accion);
            
            // Simular procesamiento
            setTimeout(() => {
                hideButtonSpinner(buttonId);
                // Aquí se ejecutaría la acción real
                alert('Acción completada: ' + accion);
            }, 1500);
        }
        
        // Auto-hide spinner como medida de seguridad
        autoHideSpinner();
    </script>
</body>
</html>
