<?php
require_once __DIR__ . '/../Model/Empleado.php';

class EmpleadoService {
    private $empleadoModel;

    public function __construct($db) {
        $this->empleadoModel = new Empleado($db);
    }

    public function obtenerTodosLosEmpleados($sucursalId = null) {
        if ($sucursalId) {
            return $this->empleadoModel->findBySucursal($sucursalId);
        }
        return $this->empleadoModel->findAll();
    }

    public function obtenerEmpleadosPorSucursal($sucursalId) {
        return $this->empleadoModel->findBySucursal($sucursalId);
    }

    public function obtenerEmpleadoPorId($id) {
        return $this->empleadoModel->findById($id);
    }

    public function crearEmpleado($nombre, $apellido, $posicion, $fechaContratacion, $salario, $sucursalId, $usuarioId) {
        $this->empleadoModel->Nombre = $nombre;
        $this->empleadoModel->Apellido = $apellido;
        $this->empleadoModel->Posicion = $posicion;
        $this->empleadoModel->FechaContratacion = $fechaContratacion;
        $this->empleadoModel->Salario = $salario;
        $this->empleadoModel->SucursalID = $sucursalId;
        $this->empleadoModel->UsuarioID = $usuarioId;
        return $this->empleadoModel->create();
    }

    public function actualizarEmpleado($id, $nombre, $apellido, $posicion, $fechaContratacion, $salario, $sucursalId, $usuarioId) {
        $this->empleadoModel->EmpleadoID = $id;
        $this->empleadoModel->Nombre = $nombre;
        $this->empleadoModel->Apellido = $apellido;
        $this->empleadoModel->Posicion = $posicion;
        $this->empleadoModel->FechaContratacion = $fechaContratacion;
        $this->empleadoModel->Salario = $salario;
        $this->empleadoModel->SucursalID = $sucursalId;
        $this->empleadoModel->UsuarioID = $usuarioId;
        return $this->empleadoModel->update();
    }

    public function usuarioAsignadoAEmpleado($usuarioId, $excluirEmpleadoId = null) {
        $query = "SELECT EmpleadoID FROM Empleado WHERE UsuarioID = :usuarioId" . ($excluirEmpleadoId ? " AND EmpleadoID != :excluirId" : "");
        $stmt = $this->empleadoModel->getConnection()->prepare($query);
        $stmt->bindParam(':usuarioId', $usuarioId);
        if ($excluirEmpleadoId) {
            $stmt->bindParam(':excluirId', $excluirEmpleadoId);
        }
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC) !== false;
    }

    public function eliminarEmpleado($id) {
        $this->empleadoModel->EmpleadoID = $id;
        return $this->empleadoModel->delete();
    }

    public function obtenerEmpleadosPorFiltros($sucursalId = null, $posicion = null) {
        return $this->empleadoModel->findByFilters($sucursalId, $posicion);
    }
}