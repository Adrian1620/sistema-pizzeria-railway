<?php
session_start();

// Verificar si el usuario está autenticado
if (!isset($_SESSION['loggedin']) || !$_SESSION['loggedin']) {
    header('Location: login.php');
    exit();
}

// Incluir archivos necesarios
require_once __DIR__ . '/../src/Model/Inventario.php'; // Ruta corregida
require_once __DIR__ . '/../src/Service/InventarioService.php'; // Ruta corregida
require_once __DIR__ . '/../src/Service/SucursalService.php';
require_once __DIR__ . '/../config/Database.php'; // Ruta corregida

// Inicializar conexión a la base de datos y servicio
$database = new Database();
$db = $database->getConnection();
$inventarioService = new InventarioService($db);
$sucursalService = new SucursalService($db);

// Determinar la acción
$action = isset($_GET['action']) ? $_GET['action'] : 'listar';

// Manejar acciones de formulario
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombreProducto = isset($_POST['nombreProducto']) ? $_POST['nombreProducto'] : '';
    $cantidad = isset($_POST['cantidad']) ? $_POST['cantidad'] : 0;
    $fechaIngreso = isset($_POST['fechaIngreso']) ? $_POST['fechaIngreso'] : '';
    $sucursalID = isset($_POST['sucursalID']) ? (int)$_POST['sucursalID'] : 0;
    // Fallback: si no llega sucursal desde el form (por seguridad), usar la sucursal asignada al usuario
    if (empty($sucursalID) && isset($_SESSION['user_id'])) {
        $usrStmt = $db->prepare("SELECT SucursalID FROM users WHERE UserID = :uid");
        $usrStmt->bindParam(':uid', $_SESSION['user_id']);
        $usrStmt->execute();
        if ($urow = $usrStmt->fetch(PDO::FETCH_ASSOC)) {
            $sucursalID = (int)($urow['SucursalID'] ?? 0);
        }
    }
    $id = isset($_POST['id']) ? $_POST['id'] : 0;

    if ($action === 'crear') {
        if (empty($sucursalID)) {
            echo "<div style='background:#f8d7da;color:#721c24;padding:10px;border-radius:6px;margin-bottom:10px;'>No tiene una sucursal asignada. Asigne una sucursal al usuario para poder crear inventario.</div>";
        } else {
            $inventarioService->crearInventario($nombreProducto, $cantidad, $fechaIngreso, $sucursalID);
            header('Location: inventario.php');
            exit();
        }
    } elseif ($action === 'editar') {
        $inventarioService->actualizarInventario($id, $nombreProducto, $cantidad, $fechaIngreso, $sucursalID);
        header('Location: inventario.php');
        exit();
    }
}

// Manejar eliminación
if ($action === 'eliminar') {
    $id = isset($_GET['id']) ? $_GET['id'] : 0;
    $inventarioService->eliminarInventario($id);
    header('Location: inventario.php');
    exit();
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pizza4elements - Gestión de Inventario</title>
    <link rel="stylesheet" href="style.css">
    <link rel="icon" href="images/logos/logo4.png" type="image/x-icon">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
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
        .form-group input {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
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
            <h1>Lista de Inventarios</h1>
            <a href="inventario.php?action=crear" class="form-group"><button><i class="fas fa-plus"></i> Agregar Nuevo producto</button></a>

            <form method="GET" action="inventario.php" style="display:flex;gap:10px;align-items:flex-end;background:#f8f9fa;padding:12px;border-radius:8px;">
                <div>
                    <label for="filter_sucursal" style="display:block;font-size:12px;color:#555;">Filtrar por Sucursal</label>
                    <select id="filter_sucursal" name="filter_sucursal" style="padding:8px;border:1px solid #ddd;border-radius:6px;">
                        <option value="">Todas</option>
                        <?php 
                        $sucursalesF = $sucursalService->obtenerTodasLasSucursales();
                        $fSucursal = isset($_GET['filter_sucursal']) ? $_GET['filter_sucursal'] : '';
                        if ($sucursalesF && $sucursalesF->rowCount() > 0) {
                            while ($sf = $sucursalesF->fetch(PDO::FETCH_ASSOC)) {
                                $sel = ($fSucursal !== '' && $fSucursal == $sf['SucursalID']) ? 'selected' : '';
                                echo '<option value="' . htmlspecialchars($sf['SucursalID']) . '" ' . $sel . '>' . htmlspecialchars($sf['Nombre']) . '</option>';
                            }
                        }
                        ?>
                    </select>
                </div>
                <div>
                    <button type="submit" style="padding:10px 14px;border:none;background:#28a745;color:#fff;border-radius:6px;cursor:pointer;">Aplicar</button>
                </div>
                <div>
                    <a href="inventario.php" style="padding:10px 14px;border:1px solid #ccc;background:#fff;color:#333;border-radius:6px;text-decoration:none;display:inline-block;">Limpiar</a>
                </div>
            </form>

            <?php
            // Determinar sucursal según rol del usuario
            $sucursalUsuario = PermissionMiddleware::obtenerSucursalUsuario($db);
            
            $fSucursal = isset($_GET['filter_sucursal']) ? $_GET['filter_sucursal'] : '';
            if (!empty($fSucursal)) {
                $inventarios = $inventarioService->obtenerInventarioPorSucursal($fSucursal);
            } else {
                $inventarios = $inventarioService->obtenerTodoElInventario($sucursalUsuario);
            }
            if ($inventarios && $inventarios->rowCount() > 0):
            ?>
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Nombre Producto</th>
                            <th>Cantidad</th>
                            <th>Fecha Ingreso</th>
                            <th>Sucursal</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($row = $inventarios->fetch(PDO::FETCH_ASSOC)): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($row['InventarioID']); ?></td>
                                <td><?php echo htmlspecialchars($row['NombreProducto']); ?></td>
                                <td><?php echo htmlspecialchars($row['Cantidad']); ?></td>
                                <td><?php echo htmlspecialchars($row['FechaIngreso']); ?></td>
                                <td>
                                    <?php 
                                    $suc = $sucursalService->obtenerSucursalPorId($row['SucursalID']);
                                    echo htmlspecialchars($suc ? $suc['Nombre'] : '');
                                    ?>
                                </td>
                                <td class="actions">
                                    <a href="inventario.php?action=editar&id=<?php echo htmlspecialchars($row['InventarioID']); ?>"><i class="fas fa-edit"></i> Editar</a>
                                    <a href="inventario.php?action=eliminar&id=<?php echo htmlspecialchars($row['InventarioID']); ?>" onclick="return confirm('¿Estás seguro de que deseas eliminar este inventario?');"><i class="fas fa-trash"></i> Eliminar</a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p>No se encontraron inventarios.</p>
            <?php endif; ?>

        <?php elseif ($action === 'crear' || $action === 'editar'): ?>
            <h1><?php echo ($action === 'crear') ? 'Agregar Nuevo producto' : 'Editar Inventario'; ?></h1>
            <form action="inventario.php?action=<?php echo htmlspecialchars($action); ?>" method="POST">
                <?php if ($action === 'editar'): ?>
                    <?php
                    $id = isset($_GET['id']) ? $_GET['id'] : 0;
                    $inventario = $inventarioService->obtenerInventarioPorId($id);

                    if (is_array($inventario) && isset($inventario['InventarioID'])):
                    ?>
                        <input type="hidden" name="id" value="<?php echo htmlspecialchars($inventario['InventarioID']); ?>">
                <?php else: ?>
                    <p>Inventario no encontrado.</p>
                <?php endif; ?>
                <?php endif; ?>
                <div class="form-group">
                    <label for="nombreProducto">Nombre del Producto:</label>
                    <input type="text" id="nombreProducto" name="nombreProducto" value="<?php echo ($action === 'editar' && isset($inventario['NombreProducto'])) ? htmlspecialchars($inventario['NombreProducto']) : ''; ?>" required>
                </div>
                <div class="form-group">
                    <label for="cantidad">Cantidad:</label>
                    <input type="number" id="cantidad" name="cantidad" value="<?php echo ($action === 'editar' && isset($inventario['Cantidad'])) ? htmlspecialchars($inventario['Cantidad']) : ''; ?>" required>
                </div>
                <div class="form-group">
                    <label for="fechaIngreso">Fecha de Ingreso:</label>
                    <input type="date" id="fechaIngreso" name="fechaIngreso" value="<?php echo ($action === 'editar' && isset($inventario['FechaIngreso'])) ? htmlspecialchars($inventario['FechaIngreso']) : ''; ?>" required>
                </div>
                <div class="form-group">
                    <label for="sucursalID_display">Sucursal:</label>
                    <?php
                    // Determinar la sucursal asignada
                    $sucursalAsignadaId = null;
                    if ($action === 'editar' && isset($inventario['SucursalID'])) {
                        $sucursalAsignadaId = $inventario['SucursalID'];
                    } else {
                        // Para crear, usar sucursal del usuario logueado
                        $usrStmt = $db->prepare("SELECT SucursalID FROM users WHERE username = :u OR UserID = :uid LIMIT 1");
                        $usrStmt->bindParam(':u', $_SESSION['username']);
                        $usrStmt->bindParam(':uid', $_SESSION['user_id']);
                        $usrStmt->execute();
                        $usrRow = $usrStmt->fetch(PDO::FETCH_ASSOC);
                        $sucursalAsignadaId = $usrRow ? $usrRow['SucursalID'] : null;
                    }
                    ?>
                    <select id="sucursalID_display" disabled>
                        <option value="">Seleccione una sucursal</option>
                        <?php 
                        $sucs = $sucursalService->obtenerTodasLasSucursales();
                        if ($sucs && $sucs->rowCount() > 0): 
                            while ($s = $sucs->fetch(PDO::FETCH_ASSOC)): 
                                $sel = ($sucursalAsignadaId && $sucursalAsignadaId == $s['SucursalID']) ? 'selected' : '';
                                ?>
                                <option value="<?php echo htmlspecialchars($s['SucursalID']); ?>" <?php echo $sel; ?>><?php echo htmlspecialchars($s['Nombre']); ?></option>
                            <?php endwhile; 
                        endif; ?>
                    </select>
                    <input type="hidden" id="sucursalID" name="sucursalID" value="<?php echo htmlspecialchars($sucursalAsignadaId ?? ''); ?>" required>
                </div>
                <div class="form-group">
                    <button type="submit"><?php echo ($action === 'crear') ? 'Agregar Inventario' : 'Actualizar Inventario'; ?></button>
                </div>
            </form>
        <?php endif; ?>
    </div>
</body>
</html>
