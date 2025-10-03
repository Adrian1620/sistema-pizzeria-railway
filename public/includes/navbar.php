<?php
require_once __DIR__ . '/../../src/Middleware/PermissionMiddleware.php';
$permitidas = PermissionMiddleware::obtenerPaginasPermitidas();
function renderItem($file,$icon,$label,$permitidas){ 
    if (in_array($file,$permitidas)) { 
        echo '<a href="'.$file.'.php"><i class="'.$icon.'"></i> '.$label.'</a>'; 
    } 
}
?>
<header class="navbar">
    <button class="menu-toggle" aria-label="Abrir menú" title="Menú">
        <i class="fas fa-bars"></i>
    </button>
    <div class="nav-left">
        <div class="navbar-logo">
            <a href="index.php" title="Pizza4elements - Inicio">
                <img src="images/logos/logo4.png" alt="Pizza4elements Logo" class="logo-img">
            </a>
        </div>
        <div class="menu-items">
            <?php 
            renderItem('sucursales','fas fa-store','Sucursales',$permitidas);
            renderItem('empleados','fas fa-users','Empleados',$permitidas);
            renderItem('menus','fas fa-utensils','Menú',$permitidas);
            renderItem('pedidos','fas fa-receipt','Pedidos',$permitidas);
            renderItem('facturas','fas fa-file-invoice','Facturas',$permitidas);
            renderItem('inventario','fas fa-box','Inventario',$permitidas);
            renderItem('movimientoinventario','fas fa-sync','Movimientos Inventario',$permitidas);
            renderItem('usuarios','fas fa-users-cog','Usuarios',$permitidas);
            ?>
            <a href="index.php"><i class="fas fa-home"></i> Inicio</a>
        </div>
    </div>
    <div class="nav-right">
        <div class="user-profile">
            <span class="user-name"><?php echo htmlspecialchars(PermissionMiddleware::obtenerNombreUsuario($db)); ?></span>
            <a href="perfil.php" class="profile-link" title="Editar Perfil">
                <i class="fas fa-user-circle"></i>
            </a>
            <a href="logout.php" class="logout-link" title="Cerrar Sesión">
                <i class="fas fa-sign-out-alt"></i>
            </a>
        </div>
    </div>
</header>
<script>
    (function(){
        var btn = document.querySelector('.menu-toggle');
        var menu = document.querySelector('.menu-items');
        if (btn && menu) {
            btn.addEventListener('click', function(){
                menu.classList.toggle('open');
            });
        }
    })();
</script>
