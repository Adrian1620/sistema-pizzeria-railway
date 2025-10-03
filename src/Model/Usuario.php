<?php
class Usuario {
    private $conn;
    private $table_name = "users";

    public $id;
    public $UserID;
    public $username;
    public $password;
    public $email;
    public $Nombre;
    public $Apellido;
    public $rol;
    public $fecha_creacion;
    public $activo;
    public $Telefono;
    public $SucursalID;

    public function __construct($db) {
        $this->conn = $db;
    }

    public function findAll() {
        $query = "SELECT UserID AS id, username, email, rol, fecha_creacion, activo, Telefono, SucursalID, Nombre, Apellido FROM " . $this->table_name . " ORDER BY fecha_creacion DESC";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt;
    }

    public function findById($id) {
        $query = "SELECT u.UserID AS id, u.username, u.email, u.rol, u.fecha_creacion, u.activo, u.Telefono, u.SucursalID, u.Nombre, u.Apellido, s.Nombre as SucursalNombre
                  FROM " . $this->table_name . " u 
                  LEFT JOIN Sucursal s ON u.SucursalID = s.SucursalID
                  WHERE u.UserID = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $id);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function findByUsername($username) {
        $query = "SELECT * FROM " . $this->table_name . " WHERE username = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $username);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function authenticate($username, $password) {
        // Primero obtener el usuario por username
        $query = "SELECT * FROM " . $this->table_name . " WHERE username = :username AND activo = 1";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':username', $username);
        $stmt->execute();
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        // Si el usuario existe, verificar la contraseña
        if ($user && password_verify($password, $user['password'])) {
            return $user;
        }
        
        return false;
    }

    public function create() {
        $query = "INSERT INTO " . $this->table_name . " (username, password, email, rol, fecha_creacion, activo, Telefono, SucursalID, Nombre, Apellido) 
                  VALUES (:username, :password, :email, :rol, NOW(), :activo, :telefono, :sucursalId, :nombre, :apellido)";
        $stmt = $this->conn->prepare($query);
        
        // Hash de la contraseña antes de almacenarla
        $hashedPassword = password_hash($this->password, PASSWORD_DEFAULT);
        
        $stmt->bindParam(':username', $this->username);
        $stmt->bindParam(':password', $hashedPassword);
        $stmt->bindParam(':email', $this->email);
        $stmt->bindParam(':rol', $this->rol);
        $stmt->bindParam(':activo', $this->activo);
        $stmt->bindParam(':telefono', $this->Telefono);
        $stmt->bindParam(':sucursalId', $this->SucursalID);
        $stmt->bindParam(':nombre', $this->Nombre);
        $stmt->bindParam(':apellido', $this->Apellido);
        
        if ($stmt->execute()) {
            return $this->username; // Retornar username en lugar de lastInsertId
        }
        return false;
    }

    public function update() {
        // Update without password if not provided
        if (!empty($this->password)) {
            $query = "UPDATE " . $this->table_name . " 
                      SET password = :password, email = :email, rol = :rol, activo = :activo, Telefono = :telefono, SucursalID = :sucursalId, Nombre = :nombre, Apellido = :apellido 
                      WHERE username = :username";
        } else {
            $query = "UPDATE " . $this->table_name . " 
                      SET email = :email, rol = :rol, activo = :activo, Telefono = :telefono, SucursalID = :sucursalId, Nombre = :nombre, Apellido = :apellido 
                      WHERE username = :username";
        }
        
        $stmt = $this->conn->prepare($query);
        
        $stmt->bindParam(':username', $this->username);
        if (!empty($this->password)) {
            // Hash de la contraseña antes de almacenarla
            $hashedPassword = password_hash($this->password, PASSWORD_DEFAULT);
            $stmt->bindParam(':password', $hashedPassword);
        }
        $stmt->bindParam(':email', $this->email);
        $stmt->bindParam(':rol', $this->rol);
        $stmt->bindParam(':activo', $this->activo);
        $stmt->bindParam(':telefono', $this->Telefono);
        $stmt->bindParam(':sucursalId', $this->SucursalID);
        $stmt->bindParam(':nombre', $this->Nombre);
        $stmt->bindParam(':apellido', $this->Apellido);
        
        if ($stmt->execute()) {
            return true;
        }
        return false;
    }

    public function delete() {
        $query = "DELETE FROM " . $this->table_name . " WHERE username = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $this->username);

        if ($stmt->execute()) {
            return true;
        }
        return false;
    }

    public function isAdmin() {
        return $this->rol === 'admin';
    }

    public function getConnection() {
        return $this->conn;
    }

    public function updateProfile() {
        $query = "UPDATE " . $this->table_name . " 
                  SET Nombre = :nombre, Apellido = :apellido, email = :email, Telefono = :telefono 
                  WHERE UserID = :user_id";
        $stmt = $this->conn->prepare($query);
        
        $stmt->bindParam(':nombre', $this->Nombre);
        $stmt->bindParam(':apellido', $this->Apellido);
        $stmt->bindParam(':email', $this->email);
        $stmt->bindParam(':telefono', $this->Telefono);
        $stmt->bindParam(':user_id', $this->UserID);
        
        return $stmt->execute();
    }
}
?>