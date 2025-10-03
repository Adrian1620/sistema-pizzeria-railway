<?php
session_start();

// Verificar si el usuario está autenticado
if (!isset($_SESSION['loggedin']) || !$_SESSION['loggedin']) {
    header('Location: login.php');
    exit();
}

// Incluir archivos necesarios
require_once __DIR__ . '/../src/Model/MenuModel.php'; // Ruta corregida
require_once __DIR__ . '/../src/Service/MenuService.php'; // Ruta corregida
require_once __DIR__ . '/../src/Service/InventarioService.php';
require_once __DIR__ . '/../config/Database.php'; // Ruta corregida

// Inicializar conexión a la base de datos y servicio
$database = new Database();
$db = $database->getConnection();
$menuService = new MenuService($db);
$inventarioService = new InventarioService($db);

// Determinar la acción
$action = isset($_GET['action']) ? $_GET['action'] : 'listar';

// Manejar acciones de formulario
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre = isset($_POST['nombre']) ? $_POST['nombre'] : '';
    $descripcion = isset($_POST['descripcion']) ? $_POST['descripcion'] : '';
    $precio = isset($_POST['precio']) ? $_POST['precio'] : 0;
    $disponible = isset($_POST['disponible']) ? 1 : 0;
    $id = isset($_POST['id']) ? $_POST['id'] : 0;

    if ($action === 'crear') {
        // Crear menú y luego guardar receta en el mismo submit
        $nuevoId = $menuService->crearMenu($nombre, $descripcion, $precio, $disponible);
        if ($nuevoId) {
            if (isset($_POST['receta']) && is_array($_POST['receta'])) {
                $pares = [];
                foreach ($_POST['receta'] as $row) {
                    $pares[] = [ 'inventario_id' => $row['inventario_id'] ?? null, 'cantidad' => $row['cantidad'] ?? null ];
                }
                $menuService->guardarReceta($nuevoId, $pares);
            }
        }
        header('Location: menus.php');
        exit();
    } elseif ($action === 'editar') {
        $menuService->actualizarMenu($id, $nombre, $descripcion, $precio, $disponible);
        // Guardar receta si viene (mismo submit)
        if (isset($_POST['receta']) && is_array($_POST['receta'])) {
            $pares = [];
            foreach ($_POST['receta'] as $row) {
                $pares[] = [ 'inventario_id' => $row['inventario_id'] ?? null, 'cantidad' => $row['cantidad'] ?? null ];
            }
            $menuService->guardarReceta($id, $pares);
        }
        header('Location: menus.php');
        exit();
    }
}

// Manejar eliminación
if ($action === 'eliminar') {
    $id = isset($_GET['id']) ? $_GET['id'] : 0;
    $menuService->eliminarMenu($id);
    header('Location: menus.php');
    exit();
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pizza4elements - Gestión de Menús</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="icon" href="images/logos/logo4.png" type="image/x-icon">
    <style>
        /* Estilos generales */
        body {
            font-family: 'Arial', sans-serif;
            background: url('images/backgrounds/Gemini_Generated_Image_61i65r61i65r61i6.png') no-repeat center center fixed;
            background-size: cover;
            color: #333;
            margin: 0;
            padding: 0;
        }


        .container {
            width: 90%;
            margin: 30px auto;
            background: rgba(255, 255, 255, 0.92);
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 0 15px rgba(0, 0, 0, 0.1);
        }

        h1 {
            text-align: center;
            color: #C70039;
            font-size: 32px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }

        table th, table td {
            padding: 12px;
            text-align: center;
            border-bottom: 1px solid #ddd;
        }

        table th {
            background-color: #C70039;
            color: #fff;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        table tr:nth-child(even) {
            background-color: #f9f9f9;
        }

        .form-group {
            margin-bottom: 20px;
            display: flex;
            flex-direction: column;
        }

        .form-group label {
            margin-bottom: 5px;
            font-weight: bold;
        }

        .form-group input[type="text"], .form-group input[type="number"] {
            padding: 10px;
            border: 1px solid #ccc;
            border-radius: 5px;
            font-size: 16px;
        }

        .form-group input[type="checkbox"] {
            width: 20px;
            height: 20px;
        }

        .actions a {
            text-decoration: none;
            color: #fff;
            padding: 8px 15px;
            margin: 0 5px;
            background-color: #FF5733;
            border-radius: 5px;
            transition: background-color 0.3s ease;
        }

        .actions a:hover {
            background-color: #FF8D1A;
        }

        button {
            background-color: #C70039;
            color: #fff;
            border: none;
            padding: 10px 20px;
            border-radius: 5px;
            font-size: 16px;
            cursor: pointer;
            transition: background-color 0.3s ease;
        }

        button:hover {
            background-color: #900C3F;
        }

        .form-group button {
            align-self: center;
        }

        @media (max-width: 768px) {
            .container {
                width: 100%;
                padding: 15px;
            }

            .navbar a {
                font-size: 16px;
            }

            table th, table td {
                font-size: 14px;
            }
        }
    </style>
</head>
<body>
    <?php include 'includes/navbar_styles.php'; ?>
    <?php include 'includes/navbar.php'; ?>

    <div class="container">
        <?php if ($action === 'listar'): ?>
            <h1>Lista de Menús</h1>
            <a href="menus.php?action=crear" class="form-group"><button><i class="fas fa-plus"></i> Agregar Nuevo Menú</button></a>
            <?php
            // Determinar sucursal según rol del usuario
            $sucursalUsuario = PermissionMiddleware::obtenerSucursalUsuario($db);
            
            $menus = $menuService->obtenerTodosLosMenus($sucursalUsuario);
            if ($menus && $menus->rowCount() > 0):
            ?>
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Nombre</th>
                            <th>Descripción</th>
                            <th>Precio</th>
                            <th>Disponible</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($row = $menus->fetch(PDO::FETCH_ASSOC)): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($row['MenuID']); ?></td>
                                <td><?php echo htmlspecialchars($row['Nombre']); ?></td>
                                <td><?php echo htmlspecialchars($row['Descripcion']); ?></td>
                                <td>Q<?php echo number_format($row['Precio'], 2); ?></td>
                                <td><?php echo $row['Disponible'] ? 'Sí' : 'No'; ?></td>
                                <td class="actions">
                                    <a href="menus.php?action=editar&id=<?php echo htmlspecialchars($row['MenuID']); ?>"><i class="fas fa-edit"></i> Editar</a>
                                    <a href="menus.php?action=eliminar&id=<?php echo htmlspecialchars($row['MenuID']); ?>" onclick="return confirm('¿Estás seguro de que deseas eliminar este menú?');"><i class="fas fa-trash"></i> Eliminar</a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p>No se encontraron menús.</p>
            <?php endif; ?>

        <?php elseif ($action === 'crear' || $action === 'editar'): ?>
            <h1><?php echo ($action === 'crear') ? 'Agregar Nuevo Menú' : 'Editar Menú'; ?></h1>
            <form action="menus.php?action=<?php echo htmlspecialchars($action); ?>" method="POST">
                <?php if ($action === 'editar'): ?>
                    <?php
                    $id = isset($_GET['id']) ? $_GET['id'] : 0;
                    $menu = $menuService->obtenerMenuPorId($id);
                    if (is_array($menu) && isset($menu['MenuID'])):
                    ?>
                        <input type="hidden" name="id" value="<?php echo htmlspecialchars($menu['MenuID']); ?>">
                    <?php else: ?>
                        <p>Menú no encontrado.</p>
                        <a href="menus.php">Volver</a>
                        <?php exit(); ?>
                    <?php endif; ?>
                <?php endif; ?>

                <div class="form-group">
                    <label for="nombre">Nombre del Menú</label>
                    <input type="text" id="nombre" name="nombre" value="<?php echo isset($menu['Nombre']) ? htmlspecialchars($menu['Nombre']) : ''; ?>" required>
                </div>

                <div class="form-group">
                    <label for="descripcion">Descripción</label>
                    <input type="text" id="descripcion" name="descripcion" value="<?php echo isset($menu['Descripcion']) ? htmlspecialchars($menu['Descripcion']) : ''; ?>" required>
                </div>

                <div class="form-group">
                    <label for="precio">Precio</label>
                    <input type="number" id="precio" name="precio" value="<?php echo isset($menu['Precio']) ? htmlspecialchars($menu['Precio']) : ''; ?>" step="0.01" required>
                </div>

                <div class="form-group">
                    <label for="disponible">Disponible</label>
                    <input type="checkbox" id="disponible" name="disponible" <?php echo isset($menu['Disponible']) && $menu['Disponible'] ? 'checked' : ''; ?>>
                </div>

                <hr>
                <h2>Receta (Ingredientes por Menú)</h2>
                <?php if ($action === 'editar' && isset($menu['MenuID'])): ?>
                    <input type="hidden" name="id" value="<?php echo htmlspecialchars($menu['MenuID']); ?>">
                <?php endif; ?>
                <div class="form-group">
                    <table>
                        <thead>
                            <tr>
                                <th>Ingrediente (Inventario)</th>
                                <th>Cantidad Requerida</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody id="receta-rows">
                            <?php 
                            $receta = ($action === 'editar' && isset($menu['MenuID'])) ? $menuService->obtenerReceta($menu['MenuID']) : [];
                            if ($receta) {
                                foreach ($receta as $idx => $r) {
                                    echo '<tr>';
                                    echo '<td><select name="receta['.$idx.'][inventario_id]" required>';
                                    $inv = $inventarioService->obtenerTodoElInventario();
                                    if ($inv && $inv->rowCount() > 0) {
                                        while ($row = $inv->fetch(PDO::FETCH_ASSOC)) {
                                            $sel = ($row['InventarioID'] == $r['InventarioID']) ? 'selected' : '';
                                            echo '<option value="'.htmlspecialchars($row['InventarioID']).'" '.$sel.'>'.htmlspecialchars($row['NombreProducto']).'</option>';
                                        }
                                    }
                                    echo '</select></td>';
                                    echo '<td><input type="number" step="0.01" name="receta['.$idx.'][cantidad]" value="'.htmlspecialchars($r['CantidadRequerida']).'" required></td>';
                                    echo '<td><button type="button" onclick="this.closest(\'tr\').remove();">Eliminar</button></td>';
                                    echo '</tr>';
                                }
                            } else {
                                // fila inicial vacía para crear
                                echo '<tr>';
                                echo '<td><select name="receta[0][inventario_id]" required>';
                                $inv = $inventarioService->obtenerTodoElInventario();
                                if ($inv && $inv->rowCount() > 0) {
                                    while ($row = $inv->fetch(PDO::FETCH_ASSOC)) {
                                        echo '<option value="'.htmlspecialchars($row['InventarioID']).'">'.htmlspecialchars($row['NombreProducto']).'</option>';
                                    }
                                }
                                echo '</select></td>';
                                echo '<td><input type="number" step="0.01" name="receta[0][cantidad]" required></td>';
                                echo '<td><button type="button" onclick="this.closest(\'tr\').remove();">Eliminar</button></td>';
                                echo '</tr>';
                            }
                            ?>
                        </tbody>
                    </table>
                </div>
                <div class="form-group">
                    <button type="button" onclick="agregarFilaReceta()"><i class="fas fa-plus"></i> Agregar ingrediente</button>
                </div>
                <div class="form-group">
                    <button type="submit"><i class="fas fa-save"></i> Guardar</button>
                </div>
            <script>
            function agregarFilaReceta() {
                const tbody = document.getElementById('receta-rows');
                const idx = tbody.querySelectorAll('tr').length;
                const tr = document.createElement('tr');
                tr.innerHTML = `
                    <td>
                        <select name="receta[${idx}][inventario_id]" required>
                            <?php 
                            $inv2 = $inventarioService->obtenerTodoElInventario();
                            if ($inv2 && $inv2->rowCount() > 0) {
                                while ($row2 = $inv2->fetch(PDO::FETCH_ASSOC)) {
                                    echo '<option value="'.htmlspecialchars($row2['InventarioID']).'">'.htmlspecialchars($row2['NombreProducto']).'</option>';
                                }
                            }
                            ?>
                        </select>
                    </td>
                    <td><input type="number" step="0.01" name="receta[${idx}][cantidad]" required></td>
                    <td><button type="button" onclick="this.closest('tr').remove();">Eliminar</button></td>
                `;
                tbody.appendChild(tr);
            }
            </script>
            </form>
        <?php endif; ?>
    </div>
</body>
</html>
