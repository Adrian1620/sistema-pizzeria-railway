<?php
session_start();

// Verificar si el usuario está autenticado
if (!isset($_SESSION['loggedin']) || !$_SESSION['loggedin']) {
    header('Location: login.php');
    exit();
}

require_once __DIR__ . '/../src/Middleware/PermissionMiddleware.php';
require_once __DIR__ . '/../src/Service/UsuarioService.php';
require_once __DIR__ . '/../config/Database.php';

// Inicializar conexión a la base de datos y servicios
$database = new Database();
$db = $database->getConnection();
$usuarioService = new UsuarioService($db);

$mensaje = '';
$error = '';

// Obtener información del usuario actual
$usuarioActual = null;
$userId = null;

// Intentar obtener el ID del usuario de diferentes formas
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
    $usuarioActual = $usuarioService->obtenerUsuarioPorId($userId);
}

// Manejar actualización del perfil
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre = trim($_POST['nombre'] ?? '');
    $apellido = trim($_POST['apellido'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $telefono = trim($_POST['telefono'] ?? '');
    
    if (empty($nombre) || empty($apellido)) {
        $error = 'Nombre y Apellido son obligatorios.';
    } else {
        $resultado = $usuarioService->actualizarPerfil($userId, $nombre, $apellido, $email, $telefono);
        if ($resultado) {
            $mensaje = 'Perfil actualizado exitosamente.';
            // Recargar datos del usuario
            $usuarioActual = $usuarioService->obtenerUsuarioPorId($userId);
        } else {
            $error = 'Error al actualizar el perfil.';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pizza4elements - Mi Perfil</title>
    <link rel="icon" href="images/logos/logo4.png" type="image/x-icon">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: url('images/backgrounds/usuarios.png') no-repeat center center fixed;
            background-size: cover;
            min-height: 100vh;
            padding: 20px;
        }

        .container {
            max-width: 600px;
            margin: 0 auto;
            background: white;
            border-radius: 15px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
            overflow: hidden;
        }

        .header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px;
            text-align: center;
        }

        .header h1 {
            font-size: 2rem;
            margin-bottom: 10px;
        }

        .header p {
            opacity: 0.9;
        }

        .form-container {
            padding: 40px;
        }

        .form-group {
            margin-bottom: 25px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #333;
        }

        .form-group input {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e1e5e9;
            border-radius: 8px;
            font-size: 16px;
            transition: border-color 0.3s ease;
        }

        .form-group input:focus {
            outline: none;
            border-color: #667eea;
        }

        .form-group input[readonly] {
            background-color: #f8f9fa;
            color: #6c757d;
        }

        .btn {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 12px 30px;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            cursor: pointer;
            transition: transform 0.2s ease;
            text-decoration: none;
            display: inline-block;
        }

        .btn:hover {
            transform: translateY(-2px);
        }

        .btn-secondary {
            background: #6c757d;
            margin-left: 10px;
        }

        .alert {
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
        }

        .alert-success {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .alert-error {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        .user-info {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 20px;
        }

        .user-info h3 {
            color: #333;
            margin-bottom: 15px;
        }

        .info-item {
            display: flex;
            justify-content: space-between;
            margin-bottom: 10px;
            padding: 8px 0;
            border-bottom: 1px solid #e9ecef;
        }

        .info-item:last-child {
            border-bottom: none;
        }

        .info-label {
            font-weight: 600;
            color: #666;
        }

        .info-value {
            color: #333;
        }
    </style>
</head>
<body>
    <?php include 'includes/navbar_styles.php'; ?>
    <?php include 'includes/navbar.php'; ?>
    
    <div class="container">
        <div class="header">
            <h1><i class="fas fa-user-circle"></i> Mi Perfil</h1>
            <p>Gestiona tu información personal</p>
        </div>

        <div class="form-container">
            <?php if ($mensaje): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($mensaje); ?>
                </div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>

            <?php if ($usuarioActual): ?>
                <div class="user-info">
                    <h3><i class="fas fa-info-circle"></i> Información Actual</h3>
                    <div class="info-item">
                        <span class="info-label">Usuario:</span>
                        <span class="info-value"><?php echo htmlspecialchars($usuarioActual['username']); ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Rol:</span>
                        <span class="info-value"><?php echo htmlspecialchars($usuarioActual['rol']); ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Sucursal:</span>
                        <span class="info-value"><?php echo htmlspecialchars($usuarioActual['SucursalNombre'] ?? 'No asignada'); ?></span>
                    </div>
                </div>

                <form method="POST">
                    <div class="form-group">
                        <label for="nombre"><i class="fas fa-user"></i> Nombre</label>
                        <input type="text" id="nombre" name="nombre" 
                               value="<?php echo htmlspecialchars($usuarioActual['Nombre'] ?? ''); ?>" 
                               required>
                    </div>

                    <div class="form-group">
                        <label for="apellido"><i class="fas fa-user"></i> Apellido</label>
                        <input type="text" id="apellido" name="apellido" 
                               value="<?php echo htmlspecialchars($usuarioActual['Apellido'] ?? ''); ?>" 
                               required>
                    </div>

                    <div class="form-group">
                        <label for="email"><i class="fas fa-envelope"></i> Email</label>
                        <input type="email" id="email" name="email" 
                               value="<?php echo htmlspecialchars($usuarioActual['email'] ?? ''); ?>">
                    </div>

                    <div class="form-group">
                        <label for="telefono"><i class="fas fa-phone"></i> Teléfono</label>
                        <input type="text" id="telefono" name="telefono" 
                               value="<?php echo htmlspecialchars($usuarioActual['Telefono'] ?? ''); ?>">
                    </div>

                    <div class="form-group">
                        <button type="submit" class="btn">
                            <i class="fas fa-save"></i> Actualizar Perfil
                        </button>
                        <a href="index.php" class="btn btn-secondary">
                            <i class="fas fa-arrow-left"></i> Volver al Inicio
                        </a>
                    </div>
                </form>
            <?php else: ?>
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-triangle"></i> No se pudo cargar la información del usuario.
                </div>
                <a href="index.php" class="btn">
                    <i class="fas fa-arrow-left"></i> Volver al Inicio
                </a>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
