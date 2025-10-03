<?php
class PermissionMiddleware {
    
    // Definir permisos por rol
    private static $permissions = [
        'admin' => [
            // Admin ve todo
            'usuarios', 'empleados', 'sucursales', 'menus', 'pedidos',
            'facturas', 'inventario', 'movimientoinventario'
        ],
        'gerente' => [
            // Todo excepto Usuarios, Sucursales, Empleados y Menú
            'pedidos', 'facturas', 'inventario', 'movimientoinventario'
        ],
        'empleado' => [
            // Solo Pedidos y Facturas
            'pedidos', 'facturas'
        ]
    ];
    
    /**
     * Verificar si el usuario tiene acceso a una página específica
     */
    public static function tienePermiso($pagina) {
        if (!isset($_SESSION['user_rol'])) {
            return false;
        }
        
        $rol = $_SESSION['user_rol'];
        
        if (!isset(self::$permissions[$rol])) {
            return false;
        }
        
        return in_array($pagina, self::$permissions[$rol]);
    }
    
    /**
     * Obtener las páginas permitidas para el rol actual
     */
    public static function obtenerPaginasPermitidas() {
        if (!isset($_SESSION['user_rol'])) {
            return [];
        }
        
        $rol = $_SESSION['user_rol'];
        
        if (!isset(self::$permissions[$rol])) {
            return [];
        }
        
        return self::$permissions[$rol];
    }
    
    /**
     * Verificar acceso y redirigir si no tiene permisos
     */
    public static function verificarAcceso($pagina) {
        if (!self::tienePermiso($pagina)) {
            $_SESSION['error_message'] = 'No tienes permisos para acceder a esta página.';
            header('Location: index.php');
            exit();
        }
    }
    
    /**
     * Obtener el nombre de la página actual
     */
    public static function obtenerPaginaActual() {
        $script = $_SERVER['SCRIPT_NAME'];
        $pagina = basename($script, '.php');
        return $pagina;
    }
    
    /**
     * Obtener la sucursal del usuario logueado
     */
    public static function obtenerSucursalUsuario($db) {
        if (!isset($_SESSION['user_rol']) || $_SESSION['user_rol'] === 'admin') {
            return null; // Admin ve todo
        }
        
        // Intentar obtener el ID del usuario de diferentes formas
        $userId = null;
        if (!empty($_SESSION['user_id'])) {
            $userId = $_SESSION['user_id'];
        } elseif (!empty($_SESSION['UserID'])) {
            $userId = $_SESSION['UserID'];
        } elseif (!empty($_SESSION['username'])) {
            // Si no hay ID, buscar por username
            $stmt = $db->prepare("SELECT UserID FROM users WHERE username = ?");
            $stmt->execute([$_SESSION['username']]);
            $usuario = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($usuario) {
                $userId = $usuario['UserID'];
            }
        }
        
        if ($userId) {
            $stmt = $db->prepare("SELECT SucursalID FROM users WHERE UserID = ?");
            $stmt->execute([$userId]);
            $userData = $stmt->fetch(PDO::FETCH_ASSOC);
            return $userData ? $userData['SucursalID'] : null;
        }
        
        return null;
    }
    
    /**
     * Obtener el nombre completo del usuario logueado
     */
    public static function obtenerNombreUsuario($db) {
        if (!isset($_SESSION['user_rol'])) {
            return 'Usuario';
        }
        
        // Intentar obtener el ID del usuario de diferentes formas
        $userId = null;
        if (!empty($_SESSION['user_id'])) {
            $userId = $_SESSION['user_id'];
        } elseif (!empty($_SESSION['UserID'])) {
            $userId = $_SESSION['UserID'];
        } elseif (!empty($_SESSION['username'])) {
            // Si no hay ID, buscar por username
            $stmt = $db->prepare("SELECT UserID FROM users WHERE username = ?");
            $stmt->execute([$_SESSION['username']]);
            $usuario = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($usuario) {
                $userId = $usuario['UserID'];
            }
        }
        
        if ($userId) {
            $stmt = $db->prepare("SELECT Nombre, Apellido FROM users WHERE UserID = ?");
            $stmt->execute([$userId]);
            $userData = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($userData) {
                $nombre = trim($userData['Nombre'] ?? '');
                $apellido = trim($userData['Apellido'] ?? '');
                $nombreCompleto = trim($nombre . ' ' . $apellido);
                return $nombreCompleto ?: 'Usuario';
            }
        }
        
        return 'Usuario';
    }
}
?> 