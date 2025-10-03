<?php
class Menu {
    private $conn;
    private $table_name = "Menu";

    public $MenuID;
    public $Nombre;
    public $Descripcion;
    public $Precio;
    public $Disponible;

    public function __construct($db) {
        $this->conn = $db;
    }

    public function findAll() {
        $query = "SELECT * FROM " . $this->table_name;
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt;
    }

    public function findBySucursal($sucursalId) {
        // Los menús son globales, pero podemos filtrar por los que se usan en pedidos de esa sucursal
        $query = "SELECT DISTINCT m.* FROM " . $this->table_name . " m 
                  LEFT JOIN DetallePedido dp ON m.MenuID = dp.MenuID 
                  LEFT JOIN Pedido p ON dp.PedidoID = p.PedidoID 
                  WHERE p.SucursalID = ? OR m.MenuID NOT IN (
                      SELECT DISTINCT dp2.MenuID FROM DetallePedido dp2 
                      JOIN Pedido p2 ON dp2.PedidoID = p2.PedidoID 
                      WHERE p2.SucursalID IS NOT NULL
                  )";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $sucursalId);
        $stmt->execute();
        return $stmt;
    }

    public function findById($id) {
        $query = "SELECT * FROM " . $this->table_name . " WHERE MenuID = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $id);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function create() {
        $query = "INSERT INTO " . $this->table_name . " (Nombre, Descripcion, Precio, Disponible) VALUES (:Nombre, :Descripcion, :Precio, :Disponible)";
        $stmt = $this->conn->prepare($query);

        $stmt->bindParam(':Nombre', $this->Nombre);
        $stmt->bindParam(':Descripcion', $this->Descripcion);
        $stmt->bindParam(':Precio', $this->Precio);
        $stmt->bindParam(':Disponible', $this->Disponible);

        if ($stmt->execute()) {
            return $this->conn->lastInsertId();
        }
        return false;
    }

    public function update() {
        $query = "UPDATE " . $this->table_name . " SET Nombre = :Nombre, Descripcion = :Descripcion, Precio = :Precio, Disponible = :Disponible WHERE MenuID = :MenuID";
        $stmt = $this->conn->prepare($query);

        $stmt->bindParam(':Nombre', $this->Nombre);
        $stmt->bindParam(':Descripcion', $this->Descripcion);
        $stmt->bindParam(':Precio', $this->Precio);
        $stmt->bindParam(':Disponible', $this->Disponible);
        $stmt->bindParam(':MenuID', $this->MenuID);

        if ($stmt->execute()) {
            return true;
        }
        return false;
    }

    public function delete() {
        $query = "DELETE FROM " . $this->table_name . " WHERE MenuID = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $this->MenuID);

        if ($stmt->execute()) {
            return true;
        }
        return false;
    }

    // Recetas: obtener ingredientes y cantidades requeridas por menú
    public function obtenerReceta($menuId) {
        $query = "SELECT r.InventarioID, r.CantidadRequerida FROM Receta r WHERE r.MenuID = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $menuId);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getConnection() {
        return $this->conn;
    }
}