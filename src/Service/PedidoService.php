<?php
require_once __DIR__ . '/../Model/Pedido.php';
require_once __DIR__ . '/../Model/MenuModel.php';
require_once __DIR__ . '/../Model/Inventario.php';
require_once __DIR__ . '/../Model/MovimientoInventario.php';

class PedidoService {
    private $pedidoModel;
    private $menuModel;
    private $inventarioModel;

    public function __construct($db) {
        $this->pedidoModel = new Pedido($db);
        $this->menuModel = new Menu($db);
        $this->inventarioModel = new Inventario($db);
    }

    public function obtenerTodosLosPedidos($sucursalId = null) {
        if ($sucursalId) {
            return $this->pedidoModel->findBySucursal($sucursalId);
        }
        return $this->pedidoModel->findAll();
    }

    public function obtenerPedidoPorId($id) {
        return $this->pedidoModel->findById($id);
    }

    public function obtenerPedidoPorIdConInfoUsuario($id) {
        return $this->pedidoModel->findByIdWithUserInfo($id);
    }

    public function crearPedido($fechaPedido, $empleadoID, $sucursalID, $usuarioID = null) {
        $this->pedidoModel->FechaPedido = $fechaPedido;
        $this->pedidoModel->EmpleadoID = $empleadoID;
        $this->pedidoModel->SucursalID = $sucursalID;
        $this->pedidoModel->UsuarioID = $usuarioID;
        if ($this->pedidoModel->create()) {
            // Retornar el ID del pedido creado
            return $this->pedidoModel->getConnection()->lastInsertId();
        }
        return false;
    }

    public function actualizarPedido($id, $fechaPedido, $empleadoID, $sucursalID, $usuarioID = null) {
        $this->pedidoModel->PedidoID = $id;
        $this->pedidoModel->FechaPedido = $fechaPedido;
        $this->pedidoModel->EmpleadoID = $empleadoID;
        $this->pedidoModel->SucursalID = $sucursalID;
        $this->pedidoModel->UsuarioID = $usuarioID;
        return $this->pedidoModel->update();
    }

    public function eliminarPedido($id) {
        $this->pedidoModel->PedidoID = $id;
        return $this->pedidoModel->delete();
    }

    public function obtenerDetallesPedido($pedidoId) {
        $query = "SELECT dp.*, m.Nombre as NombreMenu FROM DetallePedido dp 
                  JOIN Menu m ON dp.MenuID = m.MenuID 
                  WHERE dp.PedidoID = ?";
        $stmt = $this->pedidoModel->getConnection()->prepare($query);
        $stmt->bindParam(1, $pedidoId);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function eliminarDetallesPedido($pedidoId) {
        $query = "DELETE FROM DetallePedido WHERE PedidoID = ?";
        $stmt = $this->pedidoModel->getConnection()->prepare($query);
        $stmt->bindParam(1, $pedidoId);
        return $stmt->execute();
    }

    // Validar stock de inventario para una lista de detalles antes de crear/actualizar pedido
    public function validarStockParaDetalles($detalles, $sucursalID = null) {
        $faltantes = [];
        foreach ($detalles as $det) {
            if (empty($det['menu_id']) || empty($det['cantidad'])) { continue; }
            $receta = $this->menuModel->obtenerReceta($det['menu_id']);
            foreach ($receta as $r) {
                $necesario = floatval($r['CantidadRequerida']) * floatval($det['cantidad']);
                $stock = $this->inventarioModel->obtenerStock($r['InventarioID']);
                
                // Validar que el inventario sea de la misma sucursal
                if ($sucursalID) {
                    $inventarioSucursal = $this->inventarioModel->obtenerSucursalInventario($r['InventarioID']);
                    if ($inventarioSucursal != $sucursalID) {
                        $faltantes[] = [ 
                            'InventarioID' => $r['InventarioID'], 
                            'requerido' => $necesario, 
                            'stock' => $stock, 
                            'menu_id' => $det['menu_id'],
                            'error' => 'inventario_sucursal_diferente',
                            'sucursal_inventario' => $inventarioSucursal,
                            'sucursal_pedido' => $sucursalID
                        ];
                        continue;
                    }
                }
                
                if ($stock < $necesario) {
                    $faltantes[] = [ 'InventarioID' => $r['InventarioID'], 'requerido' => $necesario, 'stock' => $stock, 'menu_id' => $det['menu_id'] ];
                }
            }
        }
        return $faltantes;
    }

    // Aplicar salidas de inventario cuando el pedido se confirme
    public function aplicarSalidaInventarioPorDetalles($detalles, $pedidoId = null) {
        foreach ($detalles as $det) {
            if (empty($det['menu_id']) || empty($det['cantidad'])) { continue; }
            $receta = $this->menuModel->obtenerReceta($det['menu_id']);
            foreach ($receta as $r) {
                $cantidadSalida = floatval($r['CantidadRequerida']) * floatval($det['cantidad']);
                // Descontar stock
                $this->inventarioModel->disminuirStock($r['InventarioID'], $cantidadSalida);
                // Registrar movimiento
                $mov = new MovimientoInventario($this->pedidoModel->getConnection());
                $mov->InventarioID = $r['InventarioID'];
                $mov->TipoMovimiento = 'Salida';
                $mov->Cantidad = $cantidadSalida;
                $mov->PedidoID = $pedidoId;
                $mov->create();
            }
        }
    }
}