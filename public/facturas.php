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
require_once __DIR__ . '/../src/Model/Factura.php';
require_once __DIR__ . '/../src/Service/FacturaService.php';
require_once __DIR__ . '/../src/Service/PedidoService.php';
require_once __DIR__ . '/../src/Service/SucursalService.php';
require_once __DIR__ . '/../config/Database.php';

// Inicializar conexión a la base de datos y servicios
$database = new Database();
$db = $database->getConnection();
$facturaService = new FacturaService($db);
$pedidoService = new PedidoService($db);
$sucursalService = new SucursalService($db);

// Determinar la acción
$action = isset($_GET['action']) ? $_GET['action'] : 'listar';

// Manejar acciones de formulario
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pedidoID = isset($_POST['pedido_id']) ? $_POST['pedido_id'] : 0;
    $fechaFactura = isset($_POST['fecha_factura']) ? $_POST['fecha_factura'] : date('Y-m-d');
    $montoTotal = isset($_POST['monto_total']) ? $_POST['monto_total'] : 0.00;
    $nit = isset($_POST['nit']) ? $_POST['nit'] : '';
    $descripcion = isset($_POST['descripcion']) ? $_POST['descripcion'] : '';
    $metodoPago = isset($_POST['metodo_pago']) ? $_POST['metodo_pago'] : 'Efectivo';
    $sucursalID = isset($_POST['sucursal_id']) ? $_POST['sucursal_id'] : 0;
    $id = isset($_POST['id']) ? $_POST['id'] : 0;

    if ($action === 'crear') {
        $facturaId = $facturaService->crearFactura($pedidoID, $fechaFactura, $montoTotal, $nit, $descripcion, $metodoPago, $sucursalID);
        if ($facturaId) {
            header('Location: facturas.php?success=1&factura_id=' . $facturaId);
        } else {
            header('Location: facturas.php?error=1');
        }
        exit();
    } elseif ($action === 'editar') {
        $result = $facturaService->actualizarFactura($id, $pedidoID, $fechaFactura, $montoTotal, $nit, $descripcion, $metodoPago, $sucursalID);
        if ($result) {
            header('Location: facturas.php?success=2');
        } else {
            header('Location: facturas.php?error=2');
        }
        exit();
    }
}

// Manejar eliminación
if ($action === 'eliminar') {
    $id = isset($_GET['id']) ? $_GET['id'] : 0;
    $facturaService->eliminarFactura($id);
    header('Location: facturas.php');
    exit();
}

// Manejar generación de PDF
if ($action === 'pdf') {
    $id = isset($_GET['id']) ? $_GET['id'] : 0;
    if ($id > 0) {
        // Incluir la librería para PDF (se implementará después)
        require_once __DIR__ . '/generar_pdf_factura.php';
        generarPDFFactura($id, $facturaService, $pedidoService, $sucursalService);
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pizza4elements - Gestión de Facturas</title>
    <link rel="stylesheet" href="style.css">
    <link rel="icon" href="images/logos/logo4.png" type="image/x-icon">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        body {
            font-family: 'Arial', sans-serif;
            margin: 0;
            padding: 0;
            background: url('images/backgrounds/Gemini_Generated_Image_61i65r61i65r61i6.png') no-repeat center center fixed;
            background-size: cover;
        }


        .navbar a:hover {
            background: rgba(255, 255, 255, 0.2);
            border-radius: 5px;
        }

        .container {
            width: 90%;
            max-width: 1200px;
            margin: 20px auto;
            background: rgba(255, 255, 255, 0.9);
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.2);
        }

        h1 {
            color: #333;
            margin-top: 0;
            font-size: 24px;
            border-bottom: 2px solid #28a745;
            padding-bottom: 10px;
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
            padding: 12px;
            text-align: left;
        }

        th {
            background-color: #f8f9fa;
            color: #333;
        }

        td {
            color: #333;
        }

        tr:nth-child(even) {
            background-color: #f2f2f2;
        }

        .form-group {
            margin-bottom: 15px;
        }

        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: bold;
            color: #333;
        }

        .form-group input, .form-group select {
            width: 100%;
            padding: 10px;
            box-sizing: border-box;
            border: 1px solid #ddd;
            border-radius: 5px;
            background: #fff;
        }

        .form-group button {
            padding: 10px 20px;
            background: #28a745;
            color: #fff;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 16px;
        }

        .form-group button:hover {
            background: #218838;
        }

        .actions a {
            margin-right: 10px;
            color: #007bff;
            text-decoration: none;
        }

        .actions a:hover {
            text-decoration: underline;
        }

        .actions .fa-edit {
            color: #17a2b8;
        }

        .actions .fa-trash {
            color: #dc3545;
        }
    </style>
</head>
<body>
    <?php include 'includes/navbar_styles.php'; ?>
    <?php include 'includes/navbar.php'; ?>

    <div class="container">
        <?php if ($action === 'listar'): ?>
            <h1><i class="fas fa-file-invoice-dollar"></i> Gestión de Facturas</h1>
            
            <?php if (isset($_GET['success'])): ?>
                <?php if ($_GET['success'] == 1): ?>
                    <div style="background: #d4edda; color: #155724; padding: 10px; border-radius: 5px; margin-bottom: 20px;">
                        <i class="fas fa-check-circle"></i> ¡Factura creada exitosamente!
                        <?php if (isset($_GET['factura_id'])): ?>
                            <a href="facturas.php?action=pdf&id=<?php echo htmlspecialchars($_GET['factura_id']); ?>" style="margin-left: 10px; color: #155724;">
                                <i class="fas fa-file-pdf"></i> Descargar PDF
                            </a>
                        <?php endif; ?>
                    </div>
                <?php elseif ($_GET['success'] == 2): ?>
                    <div style="background: #d4edda; color: #155724; padding: 10px; border-radius: 5px; margin-bottom: 20px;">
                        <i class="fas fa-check-circle"></i> ¡Factura actualizada exitosamente!
                    </div>
                <?php endif; ?>
            <?php endif; ?>

            <?php if (isset($_GET['error'])): ?>
                <div style="background: #f8d7da; color: #721c24; padding: 10px; border-radius: 5px; margin-bottom: 20px;">
                    <i class="fas fa-exclamation-triangle"></i> Error al procesar la factura. Intente nuevamente.
                </div>
            <?php endif; ?>
            
            <a href="pedidos.php" class="form-group"><button><i class="fas fa-plus"></i> Crear Nueva Factura</button></a>
            <?php
            // Determinar sucursal según rol del usuario
            $sucursalUsuario = PermissionMiddleware::obtenerSucursalUsuario($db);
            
            $facturas = $facturaService->obtenerTodasLasFacturas($sucursalUsuario);
            if ($facturas && $facturas->rowCount() > 0):
            ?>
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Pedido</th>
                            <th>Fecha</th>
                            <th>Cliente/NIT</th>
                            <th>Empleado</th>
                            <th>Sucursal</th>
                            <th>Monto Total</th>
                            <th>Método Pago</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($row = $facturas->fetch(PDO::FETCH_ASSOC)): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($row['FacturaID']); ?></td>
                                <td>#<?php echo htmlspecialchars($row['PedidoID']); ?></td>
                                <td><?php echo htmlspecialchars(date('d/m/Y', strtotime($row['FechaFactura']))); ?></td>
                                <td><?php 
                                    if (is_numeric($row['Impuestos'])) {
                                        echo intval($row['Impuestos']);
                                    } else {
                                        echo htmlspecialchars($row['Impuestos'] ?: 'Consumidor Final');
                                    }
                                ?></td>
                                <td><?php echo htmlspecialchars(($row['EmpleadoNombre'] ?? '') . ' ' . ($row['EmpleadoApellido'] ?? '')); ?></td>
                                <td><?php echo htmlspecialchars($row['SucursalNombre'] ?? 'N/A'); ?></td>
                                <td style="font-weight: bold; color: #28a745;">Q<?php echo number_format($row['MontoTotal'], 2); ?></td>
                                <td><?php echo htmlspecialchars($row['MetodoPago']); ?></td>
                                <td class="actions">
                                    <a href="facturas.php?action=pdf&id=<?php echo htmlspecialchars($row['FacturaID']); ?>" style="color: #dc3545;" title="Descargar PDF">
                                        <i class="fas fa-file-pdf"></i> PDF
                                    </a>
                                    <a href="facturas.php?action=editar&id=<?php echo htmlspecialchars($row['FacturaID']); ?>" title="Editar">
                                        <i class="fas fa-edit"></i> Editar
                                    </a>
                                    <a href="facturas.php?action=eliminar&id=<?php echo htmlspecialchars($row['FacturaID']); ?>" 
                                       onclick="return confirm('¿Estás seguro de que deseas eliminar esta factura?');" title="Eliminar">
                                        <i class="fas fa-trash"></i> Eliminar
                                    </a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p style="text-align: center; color: #666; font-style: italic;">
                    <i class="fas fa-info-circle"></i> No se encontraron facturas. 
                    <a href="pedidos.php" style="color: #007bff;">Vaya a Pedidos</a> para facturar un pedido.
                </p>
            <?php endif; ?>

        <?php elseif ($action === 'crear' || $action === 'editar'): ?>
            <?php
            // Obtener información del pedido si viene desde pedidos
            $pedidoSeleccionado = null;
            $pedidoID = isset($_GET['pedido_id']) ? $_GET['pedido_id'] : 0;
            
            if ($action === 'crear' && $pedidoID > 0) {
                $pedidoInfo = $pedidoService->obtenerPedidoPorIdConInfoUsuario($pedidoID);
                if ($pedidoInfo) {
                    $pedidoSeleccionado = $pedidoInfo;
                    $montoTotal = $facturaService->calcularTotalPedido($pedidoID);
                }
            }
            
            // Para editar, obtener la factura existente
            $factura = null;
            if ($action === 'editar') {
                $facturaID = isset($_GET['id']) ? $_GET['id'] : 0;
                $factura = $facturaService->obtenerFacturaPorId($facturaID);
                if ($factura) {
                    $pedidoID = $factura['PedidoID'];
                    $pedidoInfo = $pedidoService->obtenerPedidoPorIdConInfoUsuario($pedidoID);
                    if ($pedidoInfo) {
                        $pedidoSeleccionado = $pedidoInfo;
                    }
                }
            }
            ?>
            
            <h1>
                <i class="fas fa-<?php echo ($action === 'crear') ? 'plus' : 'edit'; ?>"></i>
                <?php echo ($action === 'crear') ? 'Crear Nueva Factura' : 'Editar Factura'; ?>
            </h1>
            
            <?php if ($pedidoSeleccionado): ?>
                <div style="background: #e7f3ff; border: 1px solid #b3d9ff; padding: 15px; border-radius: 5px; margin-bottom: 20px;">
                    <h3 style="margin-top: 0; color: #004085;">
                        <i class="fas fa-shopping-cart"></i> Información del Pedido #<?php echo htmlspecialchars($pedidoID); ?>
                    </h3>
                    <p><strong>Fecha:</strong> <?php echo date('d/m/Y', strtotime($pedidoSeleccionado['FechaPedido'])); ?></p>
                    <p><strong>Empleado:</strong> <?php echo htmlspecialchars(trim(($pedidoSeleccionado['EmpleadoNombre'] ?? '') . ' ' . ($pedidoSeleccionado['EmpleadoApellido'] ?? '')) ?: 'N/A'); ?></p>
                    
                    <!-- Mostrar detalles del pedido -->
                    <?php 
                    $detallesPedido = $facturaService->obtenerDetallesPedidoParaFactura($pedidoID);
                    if ($detallesPedido && $detallesPedido->rowCount() > 0): 
                    ?>
                        <h4>Productos:</h4>
                        <table style="width: 100%; font-size: 14px;">
                            <thead>
                                <tr style="background: #f8f9fa;">
                                    <th>Producto</th>
                                    <th>Cantidad</th>
                                    <th>Precio Unit.</th>
                                    <th>Subtotal</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                $totalCalculado = 0;
                                while ($detalle = $detallesPedido->fetch(PDO::FETCH_ASSOC)): 
                                    $subtotal = $detalle['Cantidad'] * $detalle['PrecioUnitario'];
                                    $totalCalculado += $subtotal;
                                ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($detalle['MenuNombre'] ?? 'N/A'); ?></td>
                                        <td><?php echo htmlspecialchars($detalle['Cantidad']); ?></td>
                                        <td>Q<?php echo number_format($detalle['PrecioUnitario'], 2); ?></td>
                                        <td>Q<?php echo number_format($subtotal, 2); ?></td>
                                    </tr>
                                <?php endwhile; ?>
                                <tr style="background: #e9ecef; font-weight: bold;">
                                    <td colspan="3">TOTAL</td>
                                    <td>Q<?php echo number_format($totalCalculado, 2); ?></td>
                                </tr>
                            </tbody>
                        </table>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
            
            <form action="facturas.php?action=<?php echo htmlspecialchars($action); ?>" method="post" id="facturaForm">
                <?php if ($action === 'editar' && $factura): ?>
                    <input type="hidden" name="id" value="<?php echo htmlspecialchars($factura['FacturaID']); ?>">
                <?php endif; ?>
                
                <div class="form-group">
                    <label for="pedido_id">Pedido ID:</label>
                    <input type="number" id="pedido_id" name="pedido_id" 
                           value="<?php echo $pedidoID; ?>" 
                           <?php echo ($pedidoSeleccionado) ? 'readonly style="background-color: #f8f9fa;"' : ''; ?> 
                           required>
                    <small>ID del pedido a facturar</small>
                </div>
                
                <div class="form-group">
                    <label for="fecha_factura">Fecha de Factura:</label>
                    <input type="date" id="fecha_factura" name="fecha_factura" 
                           value="<?php echo ($action === 'editar' && $factura) ? $factura['FechaFactura'] : date('Y-m-d'); ?>" 
                           required>
                </div>
                
                <div class="form-group">
                    <label for="monto_total">Monto Total:</label>
                    <input type="number" id="monto_total" name="monto_total" step="0.01" 
                           value="<?php echo ($action === 'editar' && $factura) ? $factura['MontoTotal'] : ($totalCalculado ?? 0); ?>" 
                           required>
                    <small>Monto total de la factura</small>
                </div>
                
                <div class="form-group">
                    <label for="nit">NIT/Cédula del Cliente:</label>
                    <input type="number" id="nit" name="nit" 
                           value="<?php echo ($action === 'editar' && $factura) ? (is_numeric($factura['Impuestos']) ? intval($factura['Impuestos']) : '') : ''; ?>" 
                           placeholder="Ingrese solo números (ej: 12345678)">
                    <small>Opcional - Solo números. Si no se especifica será "Consumidor Final"</small>
                </div>
                
                <div class="form-group">
                    <label for="descripcion">Descripción:</label>
                    <textarea id="descripcion" name="descripcion" rows="3" style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 5px;"
                              placeholder="Descripción de los productos/servicios facturados"><?php echo ($action === 'editar' && $factura) ? htmlspecialchars($factura['Descripcion']) : ''; ?></textarea>
                    <small>Descripción detallada de lo que se está facturando</small>
                </div>
                
                <div class="form-group">
                    <label for="metodo_pago">Método de Pago:</label>
                    <select id="metodo_pago" name="metodo_pago" required>
                        <option value="Efectivo" <?php echo ($action === 'editar' && $factura && $factura['MetodoPago'] === 'Efectivo') ? 'selected' : ''; ?>>Efectivo</option>
                        <option value="Tarjeta de Crédito" <?php echo ($action === 'editar' && $factura && $factura['MetodoPago'] === 'Tarjeta de Crédito') ? 'selected' : ''; ?>>Tarjeta de Crédito</option>
                        <option value="Tarjeta de Débito" <?php echo ($action === 'editar' && $factura && $factura['MetodoPago'] === 'Tarjeta de Débito') ? 'selected' : ''; ?>>Tarjeta de Débito</option>
                        <option value="Transferencia" <?php echo ($action === 'editar' && $factura && $factura['MetodoPago'] === 'Transferencia') ? 'selected' : ''; ?>>Transferencia Bancaria</option>
                        <option value="Cheque" <?php echo ($action === 'editar' && $factura && $factura['MetodoPago'] === 'Cheque') ? 'selected' : ''; ?>>Cheque</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="sucursal_id_display">Sucursal:</label>
                    <select id="sucursal_id_display" disabled>
                        <option value="">Seleccione una sucursal</option>
                        <?php 
                        $sucursales = $sucursalService->obtenerTodasLasSucursales();
                        $sucursalValor = ($action === 'editar' && $factura) ? $factura['SucursalID'] : (($pedidoSeleccionado['SucursalID'] ?? null));
                        if ($sucursales && $sucursales->rowCount() > 0): 
                            while ($sucursal = $sucursales->fetch(PDO::FETCH_ASSOC)): ?>
                                <option value="<?php echo htmlspecialchars($sucursal['SucursalID']); ?>" 
                                    <?php echo ($sucursalValor && $sucursalValor == $sucursal['SucursalID']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($sucursal['Nombre']); ?>
                                </option>
                            <?php endwhile; 
                        endif; ?>
                    </select>
                    <input type="hidden" id="sucursal_id" name="sucursal_id" value="<?php echo htmlspecialchars($sucursalValor ?? ''); ?>" required>
                    <small>Sucursal donde se emite la factura</small>
                </div>
                
                <div class="form-group">
                    <button type="submit" style="background: #28a745; padding: 12px 20px;">
                        <i class="fas fa-<?php echo ($action === 'crear') ? 'save' : 'edit'; ?>"></i>
                        <?php echo ($action === 'crear') ? 'Crear Factura' : 'Actualizar Factura'; ?>
                    </button>
                    <a href="facturas.php" style="margin-left: 10px; padding: 12px 20px; background: #6c757d; color: white; text-decoration: none; border-radius: 5px;">
                        <i class="fas fa-arrow-left"></i> Cancelar
                    </a>
                </div>
            </form>
            
            <script>
            document.addEventListener('DOMContentLoaded', function() {
                // Auto-generar descripción basada en los productos del pedido
                const descripcionField = document.getElementById('descripcion');
                if (descripcionField.value === '' && <?php echo json_encode(isset($detallesPedido)); ?>) {
                    let descripcion = 'Factura por pedido #<?php echo $pedidoID; ?> - Productos: ';
                    <?php if (isset($totalCalculado)): ?>
                        descripcion += '<?php 
                        $detallesPedido2 = $facturaService->obtenerDetallesPedidoParaFactura($pedidoID);
                        $productos = [];
                        if ($detallesPedido2 && $detallesPedido2->rowCount() > 0) {
                            while ($det = $detallesPedido2->fetch(PDO::FETCH_ASSOC)) {
                                $productos[] = $det['Cantidad'] . 'x ' . $det['MenuNombre'];
                            }
                        }
                        echo implode(', ', $productos);
                        ?>';
                    <?php endif; ?>
                    descripcionField.value = descripcion;
                }
            });
            </script>
            
        <?php else: ?>
            <p>Acción no válida.</p>
        <?php endif; ?>
    </div>
</body>
</html>
