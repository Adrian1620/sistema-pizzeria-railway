<?php
session_start();

// Verificar si el usuario está autenticado
if (!isset($_SESSION['loggedin']) || !$_SESSION['loggedin']) {
    header('Location: login.php');
    exit();
}

require_once __DIR__ . '/../src/Middleware/AdminMiddleware.php';
$esAdmin = AdminMiddleware::esAdmin();

// Incluir archivos necesarios
require_once __DIR__ . '/../src/Service/EmpleadoService.php';
require_once __DIR__ . '/../src/Service/SucursalService.php';
require_once __DIR__ . '/../src/Service/UsuarioService.php';
require_once __DIR__ . '/../config/Database.php';

// Inicializar conexión a la base de datos y servicios
$database = new Database();
$db = $database->getConnection();
$empleadoService = new EmpleadoService($db);
$sucursalService = new SucursalService($db);
$usuarioService = new UsuarioService($db);

$action = isset($_GET['action']) ? $_GET['action'] : 'listar';
$usuarioPreseleccionado = isset($_GET['usuario_id']) ? (int)$_GET['usuario_id'] : null;

// Manejo POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $usuarioID = isset($_POST['usuarioID']) ? (int)$_POST['usuarioID'] : 0;
    $nombre = isset($_POST['nombre']) ? trim($_POST['nombre']) : '';
    $apellido = isset($_POST['apellido']) ? trim($_POST['apellido']) : '';
    $fechaContratacion = isset($_POST['fecha_contratacion']) ? $_POST['fecha_contratacion'] : '';
    $salario = isset($_POST['salario']) ? $_POST['salario'] : '';
    $sucursalID = isset($_POST['sucursalID']) ? (int)$_POST['sucursalID'] : 0;
    $posicion = isset($_POST['posicion']) ? trim($_POST['posicion']) : '';

    if ($action === 'crear') {
        if (!$usuarioID) {
            echo "<div style='color:red'>Debe seleccionar un usuario.</div>";
        } else if (!$usuarioService->usuarioIdExiste($db, $usuarioID)) {
            echo "<div style='color:red'>Usuario inválido.</div>";
        } else if ($empleadoService->usuarioAsignadoAEmpleado($usuarioID)) {
            echo "<div style='color:red'>Este usuario ya está asignado a un empleado.</div>";
        } else if ($empleadoService->crearEmpleado($nombre, $apellido, $posicion, $fechaContratacion, $salario, $sucursalID, $usuarioID)) {
            header('Location: empleados.php');
            exit();
        } else {
            echo "<div style='color:red'>Error al crear empleado.</div>";
        }
    } elseif ($action === 'editar') {
        $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
        $empleadoActual = $empleadoService->obtenerEmpleadoPorId($id);
        if ($empleadoActual) {
            // Forzar sucursal y usuario del registro actual para que no cambien desde este menú
            $sucursalID = (int)$empleadoActual['SucursalID'];
            $usuarioID = (int)($empleadoActual['UsuarioID'] ?? 0);
            if ($empleadoService->actualizarEmpleado($id, $nombre, $apellido, $posicion, $fechaContratacion, $salario, $sucursalID, $usuarioID)) {
            header('Location: empleados.php');
            exit();
        } else {
                echo "<div style='color:red'>Error al actualizar empleado.</div>";
            }
        } else {
            echo "<div style='color:red'>Empleado no encontrado.</div>";
        }
    }
}

// Manejo eliminar por GET
if ($action === 'eliminar' && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    if ($empleadoService->eliminarEmpleado($id)) {
        header('Location: empleados.php');
        exit();
    } else {
        echo "<div style='color:red'>No se pudo eliminar el empleado.</div>";
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de Empleados</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        body { font-family: Arial, sans-serif; background: url('images/backgrounds/Gemini_Generated_Image_61i65r61i65r61i6.png') no-repeat center center fixed; background-size: cover; color: #333; margin: 0; }
        .container { width: 85%; margin: 20px auto; padding: 20px; background: rgba(255, 255, 255, 0.92); border-radius: 10px; box-shadow: 0 0 10px rgba(0,0,0,0.1); }
        .form-row { display: grid; grid-template-columns: repeat(2, 1fr); gap: 14px; }
        .form-row .full { grid-column: 1 / -1; }
        .form-group { margin-bottom: 8px; }
        .form-group label { display: block; margin-bottom: 6px; font-size: 13px; color: #444; }
        .form-group input, .form-group select { width: 100%; padding: 9px 10px; border: 1px solid #ddd; border-radius: 6px; background: #fff; }
        .form-group input.readonly { background: #eff2f5; }
        .btn { background-color: #28a745; color: white; border: none; padding: 10px 15px; border-radius: 6px; cursor: pointer; display: inline-flex; align-items: center; gap: 6px; text-decoration: none; }
        .btn:hover { background-color: #218838; color: #fff; }
        .btn-info { background:#17a2b8; }
        .btn-danger { background:#dc3545; }
        .action-buttons { display:flex; gap:8px; flex-wrap: nowrap; }
        th:last-child, td:last-child { white-space: nowrap; }
        table { width: 100%; border-collapse: collapse; margin-top: 15px; background: #fff; }
        th, td { border: 1px solid #e5e5e5; padding: 10px; text-align: left; }
        th { background: #f6f7f9; }
    </style>
</head>
<body>
    <?php include 'includes/navbar_styles.php'; ?>
    <?php include 'includes/navbar.php'; ?>
    <div class="container">
        <h1 style="text-align:center;margin:0 0 8px 0;">Gestión de Empleados</h1>
        <p style="text-align:center;color:#666;margin:0 0 18px 0;">Crea empleados seleccionando un usuario del sistema y filtra por sucursal o posición.</p>

        <?php $empleadoEditar = ($action === 'editar' && isset($_GET['id'])) ? $empleadoService->obtenerEmpleadoPorId($_GET['id']) : null; ?>
        <form action="empleados.php?action=<?php echo ($empleadoEditar ? 'editar' : 'crear'); ?>" method="POST">
            <?php if ($empleadoEditar): ?>
                <input type="hidden" name="id" value="<?php echo htmlspecialchars($empleadoEditar['EmpleadoID']); ?>">
            <?php endif; ?>
            <div class="form-group full">
                <label for="usuarioID">Usuario del sistema:</label>
                <select id="usuarioID" name="usuarioID" <?php echo ($empleadoEditar ? 'disabled' : 'required'); ?> >
                    <option value="">Seleccione un usuario</option>
                        <?php 
                    $usuarios = $usuarioService->obtenerUsuariosDisponiblesParaEmpleado($db);
                    if ($usuarios && $usuarios->rowCount() > 0) {
                        while ($u = $usuarios->fetch(PDO::FETCH_ASSOC)) {
                            $selected = ($usuarioPreseleccionado && $usuarioPreseleccionado == $u['id']) ? 'selected' : '';
                            echo '<option value="' . htmlspecialchars($u['id']) . '" data-email="' . htmlspecialchars($u['email']) . '" data-rol="' . htmlspecialchars($u['rol']) . '" data-telefono="' . htmlspecialchars($u['Telefono']) . '" data-sucursal="' . htmlspecialchars($u['SucursalID']) . '" data-nombre="' . htmlspecialchars($u['Nombre'] ?? '') . '" data-apellido="' . htmlspecialchars($u['Apellido'] ?? '') . '" ' . $selected . '>' . htmlspecialchars($u['username']) . '</option>';
                        }
                    }
                    if ($empleadoEditar && !empty($empleadoEditar['UsuarioID'])) {
                        $stmtU = $db->prepare("SELECT UserID AS id, username, email, COALESCE(rol, role) AS rol, Telefono, SucursalID, Nombre, Apellido FROM users WHERE UserID = :id");
                        $stmtU->bindParam(':id', $empleadoEditar['UsuarioID']);
                        $stmtU->execute();
                        if ($urow = $stmtU->fetch(PDO::FETCH_ASSOC)) {
                            echo '<option value="' . htmlspecialchars($urow['id']) . '" data-email="' . htmlspecialchars($urow['email']) . '" data-rol="' . htmlspecialchars($urow['rol']) . '" data-telefono="' . htmlspecialchars($urow['Telefono']) . '" data-sucursal="' . htmlspecialchars($urow['SucursalID']) . '" data-nombre="' . htmlspecialchars($urow['Nombre'] ?? '') . '" data-apellido="' . htmlspecialchars($urow['Apellido'] ?? '') . '" selected>' . htmlspecialchars($urow['username']) . ' (asignado)</option>';
                        }
                    }
                    ?>
                    </select>
                </div>

            <div class="form-row">
            <div class="form-group">
                <label for="correo">Correo (del usuario):</label>
                <input type="email" id="correo" class="readonly" readonly>
            </div>
            <div class="form-group">
                <label for="telefono">Teléfono (del usuario):</label>
                <input type="text" id="telefono" class="readonly" readonly>
            </div>
            <div class="form-group">
                <label for="posicion">Posición (rol del usuario):</label>
                <input type="text" id="posicion" name="posicion" class="readonly" readonly>
        </div>
            <div class="form-group">
                <label for="sucursalID_display">Sucursal:</label>
                <select id="sucursalID_display" <?php echo ($empleadoEditar ? 'disabled' : 'disabled'); ?> >
                    <option value="">Seleccione una sucursal</option>
                    <?php 
                    $sucursales = $sucursalService->obtenerTodasLasSucursales();
                    if ($sucursales && $sucursales->rowCount() > 0) {
                        while ($s = $sucursales->fetch(PDO::FETCH_ASSOC)) {
                            $sel = ($empleadoEditar && $empleadoEditar['SucursalID'] == $s['SucursalID']) ? 'selected' : '';
                            echo '<option value="' . htmlspecialchars($s['SucursalID']) . '" ' . $sel . '>' . htmlspecialchars($s['Nombre']) . '</option>';
                        }
                    }
                    ?>
                </select>
                <input type="hidden" id="sucursalID" name="sucursalID" value="<?php echo ($empleadoEditar ? htmlspecialchars($empleadoEditar['SucursalID']) : ''); ?>" required>
            </div>

            <div class="form-row">
            <div class="form-group">
                <label for="nombre">Nombre:</label>
                <input type="text" id="nombre" name="nombre" class="readonly" readonly value="<?php echo ($empleadoEditar ? htmlspecialchars($empleadoEditar['Nombre']) : ''); ?>" required>
            </div>
            <div class="form-group">
                <label for="apellido">Apellido:</label>
                <input type="text" id="apellido" name="apellido" class="readonly" readonly value="<?php echo ($empleadoEditar ? htmlspecialchars($empleadoEditar['Apellido']) : ''); ?>" required>
            </div>
            <div class="form-group">
                <label for="fecha_contratacion">Fecha de Contratación:</label>
                <input type="date" id="fecha_contratacion" name="fecha_contratacion" value="<?php echo ($empleadoEditar ? htmlspecialchars($empleadoEditar['FechaContratacion']) : ''); ?>" required>
            </div>
            <div class="form-group">
                <label for="salario">Salario:</label>
                <input type="number" id="salario" name="salario" step="0.01" value="<?php echo ($empleadoEditar ? htmlspecialchars($empleadoEditar['Salario']) : ''); ?>" required>
            </div>
            </div>

            <div class="form-group" style="margin-top:10px;">
                <button class="btn" type="submit"><i class="fas fa-save"></i> Crear Empleado</button>
            </div>
        </form>

                <script>
                document.addEventListener('DOMContentLoaded', function() {
                    const usuarioSelect = document.getElementById('usuarioID');
                    const correoInput = document.getElementById('correo');
            const telefonoInput = document.getElementById('telefono');
                    const posicionInput = document.getElementById('posicion');
            const sucursalSelect = document.getElementById('sucursalID_display');
            const sucursalHidden = document.getElementById('sucursalID');
                    
                    // Función para auto-completar campos
                    function autoCompletarCampos() {
                        const opt = usuarioSelect.options[usuarioSelect.selectedIndex];
                        if (!opt) { return; }
                        correoInput.value = opt.getAttribute('data-email') || '';
                        telefonoInput.value = opt.getAttribute('data-telefono') || '';
                        posicionInput.value = opt.getAttribute('data-rol') || '';
                        const nombreU = opt.getAttribute('data-nombre') || '';
                        const apellidoU = opt.getAttribute('data-apellido') || '';
                        const nombreInput = document.getElementById('nombre');
                        const apellidoInput = document.getElementById('apellido');
                        if (nombreInput && !nombreInput.value) { nombreInput.value = nombreU; }
                        if (apellidoInput && !apellidoInput.value) { apellidoInput.value = apellidoU; }
                        const suc = opt.getAttribute('data-sucursal') || '';
                        if (suc) { 
                            for (const o of sucursalSelect.options) { 
                                o.selected = (o.value === suc); 
                            } 
                            sucursalHidden.value = suc; 
                        } else { 
                            sucursalHidden.value = ''; 
                        }
                    }
                    
                    // Auto-completar si hay usuario pre-seleccionado
                    if (usuarioSelect.selectedIndex > 0) {
                        autoCompletarCampos();
                    }
                    
                    usuarioSelect.addEventListener('change', autoCompletarCampos);
                    
            const initOpt = sucursalSelect.options[sucursalSelect.selectedIndex];
            if (initOpt && initOpt.value) { sucursalHidden.value = initOpt.value; }
                });
                </script>

        <h2 style="margin-top:30px;">Empleados existentes</h2>
        <form method="GET" action="empleados.php" style="display:flex;gap:10px;align-items:flex-end;background:#f8f9fa;padding:12px;border-radius:8px;">
            <div style="flex:1;">
                <label style="display:block;font-size:12px;color:#555;">Sucursal</label>
                <select name="filter_sucursal" style="width:100%;padding:8px;border:1px solid #ddd;border-radius:6px;">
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
            <div style="flex:1;">
                <label style="display:block;font-size:12px;color:#555;">Posición</label>
                <select name="filter_posicion" style="width:100%;padding:8px;border:1px solid #ddd;border-radius:6px;">
                    <option value="">Todas</option>
                    <?php
                    // Posiciones posibles desde users.rol/role actuales en empleados
                    $posibles = ['admin','empleado','gerente','employee','manager'];
                    $fPos = isset($_GET['filter_posicion']) ? $_GET['filter_posicion'] : '';
                    foreach ($posibles as $p) {
                        $sel = ($fPos !== '' && $fPos === $p) ? 'selected' : '';
                        echo '<option value="' . htmlspecialchars($p) . '" ' . $sel . '>' . htmlspecialchars($p) . '</option>';
                    }
                    ?>
                </select>
            </div>
            <div>
                <button class="btn" type="submit"><i class="fas fa-filter"></i> Aplicar</button>
            </div>
            <div>
                <a href="empleados.php" style="padding:10px 14px;border:1px solid #ccc;background:#fff;color:#333;border-radius:6px;text-decoration:none;display:inline-block;"><i class="fas fa-undo"></i> Limpiar</a>
            </div>
        </form>

        <table style="margin-top:10px;">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Nombre</th>
                    <th>Apellido</th>
                    <th>Posición</th>
                    <th>Fecha Contratación</th>
                    <th>Salario</th>
                    <th>Sucursal</th>
                    <th>Usuario</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php
                // Determinar sucursal según rol del usuario
                $sucursalUsuario = PermissionMiddleware::obtenerSucursalUsuario($db);
                
                // Aplicar filtros si vienen
                $filtroSucursal = isset($_GET['filter_sucursal']) ? $_GET['filter_sucursal'] : '';
                $filtroPosicion = isset($_GET['filter_posicion']) ? $_GET['filter_posicion'] : '';
                if (!empty($filtroSucursal) || !empty($filtroPosicion)) {
                    $empleados = $empleadoService->obtenerEmpleadosPorFiltros($filtroSucursal ?: null, $filtroPosicion ?: null);
                } else {
                    $empleados = $empleadoService->obtenerTodosLosEmpleados($sucursalUsuario);
                }
                if ($empleados && $empleados->rowCount() > 0) {
                    while ($e = $empleados->fetch(PDO::FETCH_ASSOC)) {
                        $s = $sucursalService->obtenerSucursalPorId($e['SucursalID']);
                        $sNombre = $s ? $s['Nombre'] : '';
                        $uNombre = '';
                        if (!empty($e['UsuarioID'])) {
                            $stmtU = $db->prepare("SELECT username FROM users WHERE UserID = :id");
                            $stmtU->bindParam(':id', $e['UsuarioID']);
                            $stmtU->execute();
                            $rowU = $stmtU->fetch(PDO::FETCH_ASSOC);
                            $uNombre = $rowU ? $rowU['username'] : '';
                        }
                        echo '<tr>';
                        echo '<td>' . htmlspecialchars($e['EmpleadoID']) . '</td>';
                        echo '<td>' . htmlspecialchars($e['Nombre']) . '</td>';
                        echo '<td>' . htmlspecialchars($e['Apellido']) . '</td>';
                        echo '<td>' . htmlspecialchars($e['Posicion']) . '</td>';
                        echo '<td>' . htmlspecialchars($e['FechaContratacion']) . '</td>';
                        echo '<td>Q' . number_format($e['Salario'], 2) . '</td>';
                        echo '<td>' . htmlspecialchars($sNombre) . '</td>';
                        echo '<td>' . htmlspecialchars($uNombre) . '</td>';
                        echo '<td class="action-buttons">';
                        echo '<a class="btn btn-info" href="empleados.php?action=editar&id=' . htmlspecialchars($e['EmpleadoID']) . '"><i class="fas fa-edit"></i> Editar</a>';
                        echo '<a class="btn btn-danger" href="empleados.php?action=eliminar&id=' . htmlspecialchars($e['EmpleadoID']) . '" onclick="return confirm(\'¿Eliminar este empleado?\');"><i class="fas fa-trash"></i> Eliminar</a>';
                        echo '</td>';
                        echo '</tr>';
                    }
                } else {
                    echo '<tr><td colspan="9">No hay empleados.</td></tr>';
                }
                ?>
            </tbody>
        </table>
    </div>
</body>
</html>


