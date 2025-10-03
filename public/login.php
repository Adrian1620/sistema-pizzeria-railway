<?php
// Cargar autoloader
require_once __DIR__ . '/../src/Autoloader.php';

// Cargar servicios específicos
require_once __DIR__ . '/../src/Service/SesionesTrabajoService.php';
require_once __DIR__ . '/../src/Service/UsuarioService.php';

session_start();

// Conectar a la base de datos
$database = new Database();
$db = $database->getConnection();
$sesionesService = new SesionesTrabajoService($db);
$usuarioService = new UsuarioService($db);

if (isset($_POST['login'])) {
    // Verificar rate limiting
    if (RateLimiter::isBlocked()) {
        $remainingTime = RateLimiter::getRemainingBlockTime();
        $error = "Demasiados intentos de login. Intente nuevamente en " . ceil($remainingTime / 60) . " minutos.";
        Logger::security("Login blocked due to rate limiting", ['remaining_time' => $remainingTime]);
    } else {
        // Validar entrada
        $username = InputValidator::validateUsername($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';
        
        if (!$username) {
            $error = "Nombre de usuario inválido.";
            RateLimiter::recordFailedAttempt();
        } elseif (empty($password)) {
            $error = "Contraseña requerida.";
            RateLimiter::recordFailedAttempt();
        } else {
            // Autenticar usuario con el nuevo servicio
            $user = $usuarioService->autenticarUsuario($username, $password);

            if ($user) {
                // Login exitoso
                RateLimiter::clearAttempts();
                CSRFProtection::regenerateToken();
                
                $_SESSION['loggedin'] = true;
                $_SESSION['username'] = $username;
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_rol'] = $user['rol'];
                $_SESSION['is_admin'] = ($user['rol'] === 'admin');
                
                // Log de auditoría
                Logger::audit('Login successful', $user['id'], [
                    'username' => $username,
                    'role' => $user['rol']
                ]);
        
        // Buscar empleado asociado al usuario logueado
        $queryEmpleado = "SELECT EmpleadoID FROM Empleado WHERE UsuarioID = :uid LIMIT 1";
        $stmtEmpleado = $db->prepare($queryEmpleado);
        $stmtEmpleado->bindParam(':uid', $_SESSION['user_id']);
        $stmtEmpleado->execute();
        
        if ($stmtEmpleado->rowCount() > 0) {
            $empleado = $stmtEmpleado->fetch(PDO::FETCH_ASSOC);
            $_SESSION['empleado_id'] = $empleado['EmpleadoID'];
            
            // Registrar entrada automáticamente
            $sesionesService->iniciarSesion($empleado['EmpleadoID']);
        }
        
                header('Location: index.php');
                exit();
            } else {
                // Login fallido
                $error = 'Usuario o contraseña incorrectos, o usuario inactivo.';
                RateLimiter::recordFailedAttempt();
                
                Logger::security("Failed login attempt", [
                    'username' => $username
                ]);
            }
        }
    }
}

if (isset($_POST['reset_password'])) {
    $email = $_POST['email'];
    // Asegúrate de que la columna 'email' exista en la tabla 'users'
    $query = "SELECT * FROM users WHERE email = :email";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':email', $email);
    $stmt->execute();

    if ($stmt->rowCount() > 0) {
        // Generar un token y enviar el correo
        $token = bin2hex(random_bytes(50));
        $query = "UPDATE users SET reset_token = :token WHERE email = :email";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':token', $token);
        $stmt->bindParam(':email', $email);
        $stmt->execute();

        $resetLink = "http://yourdomain.com/reset_password.php?token=" . $token;
        $subject = "Recuperación de Contraseña";
        $message = "Haz clic en el siguiente enlace para restablecer tu contraseña: " . $resetLink;
        $headers = "From: no-reply@yourdomain.com";

        if (mail($email, $subject, $message, $headers)) {
            $message = 'Hemos enviado un enlace de recuperación a tu correo electrónico.';
        } else {
            $error = 'No se pudo enviar el correo de recuperación.';
        }
    } else {
        $error = '';
    }
}


if (isset($_GET['logout'])) {
    session_destroy();
    header('Location: login.php');
    exit();
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pizza4elements - Login</title>
    <link rel="icon" href="images/logos/logo4.png" type="image/x-icon">
    <link rel="stylesheet" href="login.css?v=<?php echo time(); ?>">
</head>
<body>
    <div class="login-container">
        <img src="images/logos/logo4.png" alt="Logo" class="logo">
        
        <?php if (!isset($_SESSION['loggedin']) || !$_SESSION['loggedin']): ?>
            <form method="POST" action="">
                <?php echo CSRFProtection::getTokenField(); ?>
                <input type="text" name="username" placeholder="Usuario" required>
                <input type="password" name="password" placeholder="Contraseña" required>
                <button type="submit" name="login">Iniciar sesión</button>
            </form>
            <a href="#" id="forgot-password-link">Olvidé mi contraseña</a>
            <?php if (isset($error)): ?>
                <p class="error"><?php echo $error; ?></p>
            <?php endif; ?>
        <?php else: ?>
            <a href="?logout=true" class="logout-button">Cerrar sesión</a>
        <?php endif; ?>
    </div>

    <div id="forgot-password-modal" class="modal">
        <div class="modal-content">
            <span class="close">&times;</span>
            <h2>Recuperar Contraseña</h2>
            <form method="POST" action="">
                <input type="email" name="email" placeholder="Tu correo electrónico" required>
                <button type="submit" name="reset_password">Enviar enlace de recuperación</button>
            </form>
            <?php if (isset($message)): ?>
                <p class="message"><?php echo $message; ?></p>
            <?php endif; ?>
            <?php if (isset($error)): ?>
                <p class="error"><?php echo $error; ?></p>
            <?php endif; ?>
        </div>
    </div>

    <script>
        var modal = document.getElementById("forgot-password-modal");
        var btn = document.getElementById("forgot-password-link");
        var span = document.getElementsByClassName("close")[0];

        btn.onclick = function() {
            modal.style.display = "block";
        }

        span.onclick = function() {
            modal.style.display = "none";
        }

        window.onclick = function(event) {
            if (event.target == modal) {
                modal.style.display = "none";
            }
        }
    </script>
</body>
</html>
