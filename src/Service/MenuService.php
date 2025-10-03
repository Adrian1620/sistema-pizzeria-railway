<?php
require_once __DIR__ . '/../Model/MenuModel.php';

class MenuService {
    private $menuModel;

    public function __construct($db) {
        $this->menuModel = new Menu($db);
    }

    public function obtenerTodosLosMenus($sucursalId = null) {
        if ($sucursalId) {
            return $this->menuModel->findBySucursal($sucursalId);
        }
        return $this->menuModel->findAll();
    }

    public function obtenerMenuPorId($id) {
        return $this->menuModel->findById($id);
    }

    public function crearMenu($nombre, $descripcion, $precio, $disponible) {
        $this->menuModel->Nombre = $nombre;
        $this->menuModel->Descripcion = $descripcion;
        $this->menuModel->Precio = $precio;
        $this->menuModel->Disponible = $disponible;
        return $this->menuModel->create();
    }

    public function actualizarMenu($id, $nombre, $descripcion, $precio, $disponible) {
        $this->menuModel->MenuID = $id;
        $this->menuModel->Nombre = $nombre;
        $this->menuModel->Descripcion = $descripcion;
        $this->menuModel->Precio = $precio;
        $this->menuModel->Disponible = $disponible;
        return $this->menuModel->update();
    }

    public function eliminarMenu($id) {
        $this->menuModel->MenuID = $id;
        return $this->menuModel->delete();
    }

    // Recetas
    public function obtenerReceta($menuId) {
        return $this->menuModel->obtenerReceta($menuId);
    }

    public function guardarReceta($menuId, $paresInventarioCantidad) {
        // Borrar receta actual y reinsertar (sencillo)
        $conn = $this->menuModel->getConnection();
        $conn->beginTransaction();
        try {
            $stmtDel = $conn->prepare("DELETE FROM Receta WHERE MenuID = :menu");
            $stmtDel->bindParam(':menu', $menuId);
            $stmtDel->execute();
            if (!empty($paresInventarioCantidad)) {
                $stmtIns = $conn->prepare("INSERT INTO Receta (MenuID, InventarioID, CantidadRequerida) VALUES (:menu, :inv, :cant)");
                foreach ($paresInventarioCantidad as $par) {
                    if (empty($par['inventario_id']) || empty($par['cantidad'])) { continue; }
                    $stmtIns->bindParam(':menu', $menuId);
                    $stmtIns->bindParam(':inv', $par['inventario_id']);
                    $stmtIns->bindParam(':cant', $par['cantidad']);
                    $stmtIns->execute();
                }
            }
            $conn->commit();
            return true;
        } catch (Exception $e) {
            $conn->rollBack();
            return false;
        }
    }
}