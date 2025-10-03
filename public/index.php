<?php
session_start();

// Verificar si el usuario está autenticado
if (!isset($_SESSION['loggedin']) || !$_SESSION['loggedin']) {
    header('Location: login.php');
    exit();
}

require_once __DIR__ . '/../src/Middleware/AdminMiddleware.php';
require_once __DIR__ . '/../config/Database.php';

$esAdmin = AdminMiddleware::esAdmin();

// Inicializar conexión a la base de datos
$database = new Database();
$db = $database->getConnection();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pizza4elements - Administración</title>
    <link rel="stylesheet" href="style.css?v=<?php echo time(); ?>">
    <link rel="icon" href="images/logos/logo4.png" type="image/x-icon">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        /* Estilos adicionales para los párrafos */
        .intro p {
            font-size: 1.1rem;
            line-height: 1.6;
            margin-bottom: 1.5rem;
            padding: 0.5rem;
            border-radius: 8px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }

        .intro p i {
            color: #d9534f; /* Color para los iconos */
            margin-right: 8px;
        }

        /* Estilos para el carrusel */
        .carousel {
            position: relative;
            width: 100%;
            max-width: 800px;
            margin: 2rem auto;
            overflow: hidden;
            perspective: 1000px; /* Añadir perspectiva para efecto 3D */
        }

        .carousel-inner {
            display: flex;
            transition: transform 0.5s ease-in-out;
            transform-style: preserve-3d;
        }

        .carousel-item {
            min-width: 100%;
            box-sizing: border-box;
            transition: transform 0.5s ease-in-out;
            transform: rotateY(0deg); /* Aplicar rotación 3D */
            backface-visibility: hidden; /* Ocultar el reverso */
        }

        .carousel-item img {
            width: 100%;
            display: block;
        }

        .carousel-controls {
            position: absolute;
            top: 50%;
            width: 100%;
            display: flex;
            justify-content: space-between;
            transform: translateY(-50%);
        }

        .carousel-button {
            background: rgba(0, 0, 0, 0.5);
            border: none;
            color: white;
            padding: 10px;
            cursor: pointer;
        }
        
    </style>
</head>
<body>
    <?php include 'includes/navbar_styles.php'; ?>
    <?php include 'includes/navbar.php'; ?>

    <main>
        <?php if (isset($_SESSION['error_message'])): ?>
            <div style="background: #f8d7da; color: #721c24; padding: 15px; margin: 20px; border-radius: 8px; border: 1px solid #f5c6cb;">
                <i class="fas fa-exclamation-triangle"></i> <?php echo htmlspecialchars($_SESSION['error_message']); ?>
            </div>
            <?php unset($_SESSION['error_message']); ?>
        <?php endif; ?>
        
        <section class="intro">
            <h2><i class="fas fa-pizza-slice"></i> Bienvenidos a Pizza 4 Elementos</h2>
            <img src="images/carousel/principal.png" alt="Pizza GIF">
            <p><i class="fas fa-star"></i><strong>Descubre la Magia del Sabor en Pizza 4 elementos</strong></p>
            <p><i class="fas fa-chef"></i> En Pizza 4 elementos, nuestra pasión por la pizza no tiene límites. Desde 1995, hemos sido el lugar favorito para los amantes de la pizza en la ciudad. Cada pizza que preparamos es un testimonio de nuestra dedicación a la calidad y el sabor. Utilizamos solo ingredientes frescos y de la mejor calidad, y cada receta es cuidadosamente elaborada para ofrecerte una experiencia culinaria inigualable.</p>
            <p><i class="fas fa-mission"></i><strong>Nuestra Misión</strong></p>
            <p><i class="fas fa-hand-holding-heart"></i> En Pizza 4 elementos, nos esforzamos por ser la primera opción en pizzas para nuestros clientes. Nos comprometemos a proporcionar productos deliciosos, un excelente servicio y un ambiente acogedor en cada visita. Nuestra misión es superar tus expectativas con cada bocado y ofrecerte un servicio que te haga sentir como en casa.</p>
            <p><i class="fas fa-users"></i><strong>¿Quiénes Somos?</strong></p>
            <p><i class="fas fa-user-tie"></i> Somos un equipo apasionado por la pizza, dirigido por nuestro fundador, siempre soñó con crear un lugar donde las personas pudieran disfrutar de pizzas frescas y deliciosas en un ambiente amigable. Desde nuestros humildes comienzos, hemos crecido y evolucionado, manteniendo siempre nuestro enfoque en la calidad y el servicio.</p>
            
            <div class="carousel">
                <div class="carousel-inner">
                    <div class="carousel-item">
                        <img src="images/carousel/pizza1.png" alt="Pizza 1">
                    </div>
                   
                    <div class="carousel-item">
                        <img src="images/carousel/pizza2.png" alt="Pizza 2">
                    </div>
                    <div class="carousel-item">
                        <img src="images/carousel/pizza3.png" alt="Pizza 3">
                    </div>
                    <div class="carousel-item">
                        <img src="images/carousel/pizza4.png" alt="Pizza 4">
                    </div>
                </div>
                <div class="carousel-controls">
                    <button class="carousel-button" id="prev"><i class="fas fa-chevron-left"></i></button>
                    <button class="carousel-button" id="next"><i class="fas fa-chevron-right"></i></button>
                </div>
            </div>
            
        </section>
    </main>

    <footer>
        <p>&copy; 2025 Pizza 4 Elementos. Todos los derechos reservados.</p>
    </footer>

    <script>
        const prevButton = document.getElementById('prev');
        const nextButton = document.getElementById('next');
        const carouselInner = document.querySelector('.carousel-inner');
        let index = 0;
        const totalItems = document.querySelectorAll('.carousel-item').length;

        function showSlide(slideIndex) {
            const offset = -slideIndex * 100;
            carouselInner.style.transform = `translateX(${offset}%)`;
        }

        prevButton.addEventListener('click', () => {
            index = (index > 0) ? index - 1 : totalItems - 1;
            showSlide(index);
        });

        nextButton.addEventListener('click', () => {
            index = (index < totalItems - 1) ? index + 1 : 0;
            showSlide(index);
        });

        // Optional: Auto-slide
        setInterval(() => {
            nextButton.click();
        }, 5000);
    </script>
</body>
</html>
