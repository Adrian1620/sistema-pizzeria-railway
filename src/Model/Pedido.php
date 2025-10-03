<?php
class Pedido {
    private $conn;
    private $table_name = "Pedido";

    public $PedidoID;
    public $FechaPedido;
    public $EmpleadoID;
    public $SucursalID;
    public $UsuarioID; // Usuario creador del pedido

    public function __construct($db) {
        $this->conn = $db;
    }

    public function getConnection() {
        return $this->conn;
    }

    public function findAll() {
        $query = "SELECT * FROM " . $this->table_name;
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt;
    }

    public function findBySucursal($sucursalId) {
        $query = "SELECT * FROM " . $this->table_name . " WHERE SucursalID = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $sucursalId);
        $stmt->execute();
        return $stmt;
    }

    public function findById($id) {
        $query = "SELECT * FROM " . $this->table_name . " WHERE PedidoID = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $id);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function findByIdWithUserInfo($id) {
        $query = "SELECT p.*, 
                         COALESCE(e.Nombre, u.Nombre) as EmpleadoNombre, 
                         COALESCE(e.Apellido, u.Apellido) as EmpleadoApellido
                  FROM " . $this->table_name . " p 
                  LEFT JOIN Empleado e ON p.EmpleadoID = e.EmpleadoID
                  LEFT JOIN users u ON p.UsuarioID = u.UserID
                  WHERE p.PedidoID = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $id);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function create() {
        $query = "INSERT INTO " . $this->table_name . " (FechaPedido, EmpleadoID, SucursalID, UsuarioID) VALUES (:FechaPedido, :EmpleadoID, :SucursalID, :UsuarioID)";
        $stmt = $this->conn->prepare($query);

        $stmt->bindParam(':FechaPedido', $this->FechaPedido);
        
        // Manejar EmpleadoID NULL o vacío
        if (empty($this->EmpleadoID)) {
            $stmt->bindValue(':EmpleadoID', null, PDO::PARAM_NULL);
        } else {
            $stmt->bindParam(':EmpleadoID', $this->EmpleadoID);
        }
        
        $stmt->bindParam(':SucursalID', $this->SucursalID);
        if (empty($this->UsuarioID)) {
            $stmt->bindValue(':UsuarioID', null, PDO::PARAM_NULL);
        } else {
            $stmt->bindParam(':UsuarioID', $this->UsuarioID);
        }

        if ($stmt->execute()) {
            return true;
        }
        return false;
    }

    public function update() {
        $query = "UPDATE " . $this->table_name . " SET FechaPedido = :FechaPedido, EmpleadoID = :EmpleadoID, SucursalID = :SucursalID, UsuarioID = :UsuarioID WHERE PedidoID = :PedidoID";
        $stmt = $this->conn->prepare($query);

        $stmt->bindParam(':FechaPedido', $this->FechaPedido);
        
        // Manejar EmpleadoID NULL o vacío
        if (empty($this->EmpleadoID)) {
            $stmt->bindValue(':EmpleadoID', null, PDO::PARAM_NULL);
        } else {
            $stmt->bindParam(':EmpleadoID', $this->EmpleadoID);
        }
        
        $stmt->bindParam(':SucursalID', $this->SucursalID);
        if (empty($this->UsuarioID)) {
            $stmt->bindValue(':UsuarioID', null, PDO::PARAM_NULL);
        } else {
            $stmt->bindParam(':UsuarioID', $this->UsuarioID);
        }
        $stmt->bindParam(':PedidoID', $this->PedidoID);

        if ($stmt->execute()) {
            return true;
        }
        return false;
    }

    public function delete() {
        $query = "DELETE FROM " . $this->table_name . " WHERE PedidoID = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $this->PedidoID);

        if ($stmt->execute()) {
            return true;
        }
        return false;
    }
}