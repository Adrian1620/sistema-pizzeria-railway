<?php
class Empleado {
    private $conn;
    private $table_name = "Empleado";

    public $EmpleadoID;
    public $Nombre;
    public $Apellido;
    public $FechaContratacion;
    public $Posicion;
    public $Salario;
    public $SucursalID;
    public $UsuarioID;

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
        $query = "SELECT * FROM " . $this->table_name . " WHERE EmpleadoID = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $id);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function create() {
        $query = "INSERT INTO " . $this->table_name . " (Nombre, Apellido, Posicion, FechaContratacion, Salario, SucursalID, UsuarioID) VALUES (:Nombre, :Apellido, :Posicion, :FechaContratacion, :Salario, :SucursalID, :UsuarioID)";
        $stmt = $this->conn->prepare($query);
        
        $stmt->bindParam(':Nombre', $this->Nombre);
        $stmt->bindParam(':Apellido', $this->Apellido);
        $stmt->bindParam(':Posicion', $this->Posicion);
        $stmt->bindParam(':FechaContratacion', $this->FechaContratacion);
        $stmt->bindParam(':Salario', $this->Salario);
        $stmt->bindParam(':SucursalID', $this->SucursalID);
        $stmt->bindParam(':UsuarioID', $this->UsuarioID);
        if ($stmt->execute()) {
            return true;
        }
        return false;
    }

    public function update() {
        $query = "UPDATE " . $this->table_name . " SET Nombre = :Nombre, Apellido = :Apellido, Posicion = :Posicion, FechaContratacion = :FechaContratacion, Salario = :Salario, SucursalID = :SucursalID, UsuarioID = :UsuarioID WHERE EmpleadoID = :EmpleadoID";
        $stmt = $this->conn->prepare($query);
        
        $stmt->bindParam(':Nombre', $this->Nombre);
        $stmt->bindParam(':Apellido', $this->Apellido);
        $stmt->bindParam(':Posicion', $this->Posicion);
        $stmt->bindParam(':FechaContratacion', $this->FechaContratacion);
        $stmt->bindParam(':Salario', $this->Salario);
        $stmt->bindParam(':SucursalID', $this->SucursalID);
        $stmt->bindParam(':UsuarioID', $this->UsuarioID);
        $stmt->bindParam(':EmpleadoID', $this->EmpleadoID);
        
        if ($stmt->execute()) {
            return true;
        }
        return false;
    }

    public function delete() {
        $query = "DELETE FROM " . $this->table_name . " WHERE EmpleadoID = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $this->EmpleadoID);

        if ($stmt->execute()) {
            return true;
        }
        return false;
    }

    public function findByFilters($sucursalId = null, $posicion = null) {
        $conditions = [];
        if (!empty($sucursalId)) {
            $conditions[] = "SucursalID = :SucursalID";
        }
        if (!empty($posicion)) {
            $conditions[] = "Posicion = :Posicion";
        }
        $where = count($conditions) ? (" WHERE " . implode(" AND ", $conditions)) : "";
        $query = "SELECT * FROM " . $this->table_name . $where . " ORDER BY EmpleadoID DESC";
        $stmt = $this->conn->prepare($query);
        if (!empty($sucursalId)) {
            $stmt->bindParam(':SucursalID', $sucursalId);
        }
        if (!empty($posicion)) {
            $stmt->bindParam(':Posicion', $posicion);
        }
        $stmt->execute();
        return $stmt;
    }
}